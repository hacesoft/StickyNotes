#!/bin/sh
# Sticky Notes: lossless one-time archive of known historic version-named CSS/JS.
# Hungarian notation: p=path, s=string, i=integer; uppercase historical shell globals retained.
# History: 2.0.31 (2026-12-03) - stable active asset names; archive old versions only.
# History: 2.0.30 (2026-12-02) - two-pass validation and lossless archiving.
set -eu
ROOT="${1:-.}"
ROOT="$(CDPATH= cd -- "$ROOT" && pwd)" || exit 1
APP="$ROOT/src"
INFO="$APP/appinfo/info.xml"
[ -f "$INFO" ] || { printf 'FAIL: No src/appinfo/info.xml\n' >&2; exit 1; }
VERSION="$(sed -n 's:.*<version>\([^<]*\)</version>.*:\1:p' "$INFO" | head -n 1)"
printf '%s' "$VERSION" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+$' || { printf 'FAIL: Invalid app version: %s\n' "$VERSION" >&2; exit 1; }

# First verify all live assets and all consuming PHP files before moving anything.
for sFolder in css js; do
    [ -d "$APP/$sFolder" ] && [ ! -L "$APP/$sFolder" ] || { printf 'FAIL: Missing/unsafe asset folder: %s\n' "$sFolder" >&2; exit 1; }
done
for sExpected in css/style.css js/app.js js/dashboard.js js/hc-core-guard.js; do
    [ -f "$APP/$sExpected" ] && [ ! -L "$APP/$sExpected" ] || { printf 'FAIL: Missing/unsafe stable asset: %s\n' "$sExpected" >&2; exit 1; }
done
for sPair in \
    "templates/main.php|'hc-core-guard'" \
    "templates/main.php|'style'" \
    "lib/Controller/PageController.php|'js/app.js'" \
    "lib/Dashboard/StickyNotesWidget.php|'dashboard'"; do
    sFile="${sPair%%|*}"
    sNeedle="${sPair#*|}"
    [ -f "$APP/$sFile" ] && grep -Fq "$sNeedle" "$APP/$sFile" || {
        printf 'FAIL: Missing canonical PHP resource reference: %s (%s)\n' "$sFile" "$sNeedle" >&2
        exit 1
    }
done
if grep -REq '(style|app|dashboard|hc-core-guard)-[0-9]+\.[0-9]+\.[0-9]+' "$APP/templates" "$APP/lib"; then
    printf 'FAIL: Old CSS/JS filename referenced by active PHP code; review references first.\n' >&2
    exit 1
fi

# Strict preflight: accept exactly the four stable files or known old-version
# filename families, nothing else. No edits if an unknown file or symlink exists.
for pAsset in "$APP/css/"* "$APP/js/"*; do
    [ -e "$pAsset" ] || [ -L "$pAsset" ] || continue
    [ -f "$pAsset" ] && [ ! -L "$pAsset" ] || { printf 'FAIL: Unsafe CSS/JS asset: %s\n' "$pAsset" >&2; exit 1; }
    case "$pAsset" in
        "$APP/css/style.css"|"$APP/js/app.js"|"$APP/js/dashboard.js"|"$APP/js/hc-core-guard.js") continue ;;
    esac
    sFile="${pAsset##*/}"
    sCandidate=''
    case "$pAsset" in
        "$APP/css/style-"*".css") sCandidate="${sFile#style-}"; sCandidate="${sCandidate%.css}" ;;
        "$APP/js/app-"*".js") sCandidate="${sFile#app-}"; sCandidate="${sCandidate%.js}" ;;
        "$APP/js/dashboard-"*".js") sCandidate="${sFile#dashboard-}"; sCandidate="${sCandidate%.js}" ;;
        "$APP/js/hc-core-guard-"*".js") sCandidate="${sFile#hc-core-guard-}"; sCandidate="${sCandidate%.js}" ;;
        *) printf 'FAIL: Unexpected CSS/JS source file, will not move: %s\n' "$pAsset" >&2; exit 1 ;;
    esac
    printf '%s' "$sCandidate" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+$' || {
        printf 'FAIL: Unrecognized historical asset version: %s\n' "$pAsset" >&2; exit 1
    }
    # Do not silently relocate a newer or same-release asset from an
    # overlapping checkout: only a strictly older version is historical.
    awk -v old="$sCandidate" -v current="$VERSION" 'BEGIN {
        split(old, a, "."); split(current, b, ".");
        for (i=1; i<=3; i++) {
            if ((a[i]+0)<(b[i]+0)) exit 0;
            if ((a[i]+0)>(b[i]+0)) exit 1;
        }
        exit 1;
    }' || { printf 'FAIL: Not an older frontend version: %s\n' "$pAsset" >&2; exit 1; }
done
# Backups never belong in the Nextcloud runtime or public source archive.
[ ! -L "$ROOT/.hc-asset-archives" ] || { printf 'FAIL: Unsafe archive symlink\n' >&2; exit 1; }
[ ! -e "$ROOT/.hc-asset-archives" ] || [ -d "$ROOT/.hc-asset-archives" ] || { printf 'FAIL: Unsafe archive destination\n' >&2; exit 1; }
iArchived=0
sArchiveBatch=''
for pAsset in "$APP/css/"* "$APP/js/"*; do
    [ -f "$pAsset" ] || continue
    case "$pAsset" in
        "$APP/css/style.css"|"$APP/js/app.js"|"$APP/js/dashboard.js"|"$APP/js/hc-core-guard.js") continue ;;
    esac
    if [ -z "$sArchiveBatch" ]; then
        sArchiveBatch="$ROOT/.hc-asset-archives/$(date -u +%Y%m%dT%H%M%SZ).$$"
        (umask 077; mkdir -p "$sArchiveBatch/css" "$sArchiveBatch/js") || exit 1
    fi
    case "$pAsset" in "$APP/css/"*) sFolder='css';; *) sFolder='js';; esac
    pDestination="$sArchiveBatch/$sFolder/${pAsset##*/}"
    [ ! -e "$pDestination" ] && [ ! -L "$pDestination" ] || { printf 'FAIL: Archive collision: %s\n' "$pDestination" >&2; exit 1; }
    mv "$pAsset" "$pDestination" || { printf 'FAIL: Could not archive %s\n' "$pAsset" >&2; exit 1; }
    iArchived=$((iArchived + 1))
done
if [ "$iArchived" -gt 0 ]; then
    printf 'ARCHIVED: %s known historic CSS/JS files moved to %s\n' "$iArchived" "$sArchiveBatch"
else
    printf 'PASS: No historic CSS/JS files; four stable frontend assets remain.\n'
fi
