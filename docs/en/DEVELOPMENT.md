[🇨🇿 Česky](../cz/DEVELOPMENT_CZ.md) | [🇬🇧 **English**](DEVELOPMENT.md)

# Developer and release package guide

This repository includes complete application source. It is **not** itself an official signed Nextcloud App Store installation package.

| Path | Purpose |
| --- | --- |
| `src/` | Source tree installed as `custom_apps/hc_stickynotes/` (by a suitable deployment mechanism) |
| `docs/` | Public Czech/English instructions |
| `install.sh`, `uninstall.sh` | Developer-only Docker deployment/recovery and removal |
| `scripts/` | Helpers required by those Docker scripts |
| `build-release.sh` | Builds unsigned artifacts and checks their content; not an approval or a signature |
| `release/` | Local generated archives, excluded from Git |

**Development handoff:** Supply exactly one complete, unverified project archive named `hc_stickynotes-2.0.44-RAW-SOURCE.zip`, with one project-root directory. Its app ID and version must agree with `src/appinfo/info.xml`. This RAW archive is **only a development input**, never a GitHub source release. For local build checks, `sh build-release.sh` generates unsigned artifacts in ignored `release/`, including a locally generated `-full-source.zip` projection. That projection is **not approved for direct publication**; only the separately verified release-system export can be published as `-full-source.zip`. Screenshot images are hosted separately and are not packaged here.

**Release separation:** Local build archives are not signed, verified public releases. The maintainer verifies the exact source and runtime contents, signs the final installation archive, and publishes only the approved export. Never commit or distribute private signing keys, certificates, diagnostic logs, internal audit reports or generated build folders. Changing a signed installation package invalidates its integrity signature.

**Docker developer deployment:** Only if the local layout is compatible and you have backups, run `sudo sh install.sh`. It is a privileged deployment script, not the recommended method for users. See [installation guide](INSTALL.md) and [recovery](INSTALLER_RECOVERY.md). Private release evidence and local diagnostic data are kept outside the public source tree.

[Official Nextcloud App Store developer guide](https://nextcloudappstore.readthedocs.io/en/latest/developer.html) · [Main README](../../README.md)

## Stable CSS/JS filenames

[CSS/JS asset lifecycle](FRONTEND_ASSETS.md) – since 2.0.31, frontend filenames stay constant and their contents are replaced on update. Recognized obsolete version-suffixed files are archived safely in developer checkouts; tracked historical files should also be deleted from the Git repository in the corresponding commit.

The new `screenshot/01_1.png` link is present in sources; Publisher must independently check its availability, integrity and any newly approved baseline hash.
