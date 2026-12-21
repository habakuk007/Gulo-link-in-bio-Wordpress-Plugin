#!/usr/bin/env bash
# Builds the docs site with Zensical (zensical.toml) into a folder.
#
# Usage: bash .github/scripts/build-docs.sh <outDir> [ref] [stable|next]
#   ref      Git ref used for links to repository files outside docs/ (SECURITY.md ...); default: develop.
#   channel  "next" marks the build as unreleased: banner, noindex and a /next/ site URL.
# Needs: pip install -r requirements-docs.txt
set -euo pipefail

out="${1:?Usage: build-docs.sh <outDir> [ref] [stable|next]}"
ref="${2:-develop}"
channel="${3:-stable}"
repo="https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin"

cd "$(dirname "${BASH_SOURCE[0]}")/../.."
config="zensical.toml"
if [ "$channel" = "next" ]; then
	# The temporary copy has to stay in the repo root: docs_dir is relative to the config file.
	config="zensical.next.tmp.toml"
	trap 'rm -f "$config"' EXIT
	sed 's#^site_url = "\(.*\)"#site_url = "\1next/"#' zensical.toml > "$config"
	grep -q 'next/"$' <(grep '^site_url' "$config") || { echo "::error::site_url rewrite for /next/ failed"; exit 1; }
	printf '\n[project.extra]\nchannel = "next"\n' >> "$config"
fi

rm -rf "$out"
zensical build --clean -f "$config"
# site_dir in the config is _site; move it when another folder is wanted.
if [ "$(realpath -m "$out")" != "$(realpath -m _site)" ]; then
	mv _site "$out"
fi

# Links to files outside docs/ (SECURITY.md, CONTRIBUTING.md, README.md) point to the repository.
find "$out" -name '*.html' -print0 | xargs -0 -r sed -i -E \
	"s#href=\"(\.\./)+(SECURITY|CONTRIBUTING|README)\.html(\#[^\"]*)?\"#href=\"$repo/blob/$ref/\2.md\3\"#g"
echo "Site written to $out ($channel, links to $ref)"
