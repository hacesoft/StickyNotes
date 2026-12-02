#!/bin/sh
# Hacesoft Sticky Notes: lossless cleanup of obsolete version-named frontend assets.
# Hungarian naming: p=path, s=string, i=integer, b=boolean; uppercase legacy constants retained.
# History: 2.0.30 (2026-12-02) - archive old assets during normal installation/build.
# Only four known filename families are eligible. Unknown assets FAIL rather than disappear.
set -eu
ROOT="${1:-.}"
ROOT="$(CDPATH= cd -- "$ROOT" && pwd)" || exit 1
APP="$ROOT/src"
INFO="$APP/appinfo/info.xml"
[ -f "$INFO" ] || { printf 'FAIL: No src/appinfo/info.xml\n' >&2; exit 1; }
VERSION="$(sed -n 's:.*<version>\([^<]*\)</version>.*:\1:p' "$INFO" | head -n 1)"
printf '%s' "$VERSION" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+$' || { printf 'FAIL: Invalid app version: %s\n' "$VERSION" >&2; exit 1; }

# First check every source asset, without any mutations.
# This prevents accidentally archiving unknown files while a project is incomplete.
for sExpected in "css/style-$VERSION.css" "js/app-$VERSION.js" "js/dashboard-$VERSION.js" "js/hc-core-guard-$VERSION.js"; do
    [ -f "$APP/$sExpected" ] && [ ! -L "$APP/$sExpected" ] || { printf 'FAIL: Missing/unsafe current release asset: %s\n' "$sExpected" >&2; exit 1; }
done
# Refuse to archive old assets when PHP still points at them (overlay mistakes).
# These checks run before any mv, so a partially updated project remains recoverable.
for sPair in \
    "templates/main.php|style-$VERSION" \
    "templates/main.php|hc-core-guard-$VERSION" \
    "lib/Controller/PageController.php|app-$VERSION.js" \
    "lib/Dashboard/StickyNotesWidget.php|dashboard-$VERSION"; do
    sFile="${sPair%%|*}"
    sNeedle="${sPair#*|}"
    [ -f "$APP/$sFile" ] && grep -Fq "$sNeedle" "$APP/$sFile" || {
        printf 'FAIL: Active PHP asset reference is missing or outdated: %s (%s)\n' "$sFile" "$sNeedle" >&2
        exit 1
    }
done
for pAsset in "$APP/css/"*.css "$APP/js/"*.js; do
    [ -e "$pAsset" ] || [ -L "$pAsset" ] || continue
    [ -f "$pAsset" ] && [ ! -L "$pAsset" ] || { printf 'FAIL: Non-file/symlink frontend asset: %s\n' "$pAsset" >&2; exit 1; }
    case "$pAsset" in
        "$APP/css/style-$VERSION.css"|"$APP/js/app-$VERSION.js"|"$APP/js/dashboard-$VERSION.js"|"$APP/js/hc-core-guard-$VERSION.js") continue ;;
    esac
    sFile="${pAsset##*/}"
    case "$pAsset" in
        "$APP/css/style-"*".css") sCandidate="${sFile#style-}"; sCandidate="${sCandidate%.css}" ;;
        "$APP/js/app-"*".js") sCandidate="${sFile#app-}"; sCandidate="${sCandidate%.js}" ;;
        "$APP/js/dashboard-"*".js") sCandidate="${sFile#dashboard-}"; sCandidate="${sCandidate%.js}" ;;
        "$APP/js/hc-core-guard-"*".js") sCandidate="${sFile#hc-core-guard-}"; sCandidate="${sCandidate%.js}" ;;
        *) printf 'FAIL: Unexpected CSS/JS asset, not safe to move: %s\n' "$pAsset" >&2; exit 1 ;;
    esac
    printf '%s' "$sCandidate" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+$' || {
        printf 'FAIL: Unrecognized versioned CSS/JS asset: %s\n' "$pAsset" >&2; exit 1;
    }
done

# Move only recognized historic version filenames. The archive is outside src/,
# excluded from Git and from allowlisted public release packages.
iArchived=0
sArchiveBatch=''
for pAsset in "$APP/css/"*.css "$APP/js/"*.js; do
    [ -f "$pAsset" ] || continue
    case "$pAsset" in
        "$APP/css/style-$VERSION.css"|"$APP/js/app-$VERSION.js"|"$APP/js/dashboard-$VERSION.js"|"$APP/js/hc-core-guard-$VERSION.js") continue ;;
    esac
    if [ -z "$sArchiveBatch" ]; then
        [ ! -L "$ROOT/.hc-asset-archives" ] || { printf 'FAIL: Unsafe archive symlink\n' >&2; exit 1; }
        [ ! -e "$ROOT/.hc-asset-archives" ] || [ -d "$ROOT/.hc-asset-archives" ] || { printf 'FAIL: Archive root must be a directory\n' >&2; exit 1; }
        sArchiveBatch="$ROOT/.hc-asset-archives/$(date -u +%Y%m%dT%H%M%SZ).$$"
        (umask 077; mkdir -p "$sArchiveBatch/css" "$sArchiveBatch/js") || exit 1
    fi
    case "$pAsset" in "$APP/css/"*) sFolder='css';; *) sFolder='js';; esac
    pDestination="$sArchiveBatch/$sFolder/${pAsset##*/}"
    [ ! -e "$pDestination" ] && [ ! -L "$pDestination" ] || { printf 'FAIL: Asset backup conflict: %s\n' "$pDestination" >&2; exit 1; }
    mv "$pAsset" "$pDestination" || { printf 'FAIL: Cannot archive %s\n' "$pAsset" >&2; exit 1; }
    iArchived=$((iArchived + 1))
done
if [ "$iArchived" -gt 0 ]; then
    printf 'ARCHIVED: %s obsolete CSS/JS files, safely moved to %s\n' "$iArchived" "$sArchiveBatch"
else
    printf 'PASS: No obsolete frontend files; active CSS/JS set is clean (%s)\n' "$VERSION"
fi
