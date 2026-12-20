#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 3 ]; then
    echo 'Usage: bash bin/build-agent-docs-release.sh <new-output-directory> <default-2.x-tag> <2.x-tag> [<2.x-tag> ...]' >&2
    exit 2
fi

script_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)
repo=$(git -C "$script_dir" rev-parse --show-toplevel)
out=$1
latest=$2
shift 2
if [[ ! "$latest" =~ ^2\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$ ]]; then
    echo 'The default must be an exact 2.x tag.' >&2
    exit 2
fi

scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT
args=()
for tag in "$@"; do
    if [[ ! "$tag" =~ ^2\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$ ]]; then
        printf 'Expected an exact 2.x tag: %s\n' "$tag" >&2
        exit 2
    fi
    # Match the literal tag, never a branch or an abbreviated object name.
    if ! sha=$(git -C "$repo" rev-parse --verify --quiet "refs/tags/$tag^{commit}"); then
        printf 'Release tag not found: %s\n' "$tag" >&2
        exit 2
    fi
    if [ -e "$scratch/$tag" ]; then
        printf 'Duplicate release tag: %s\n' "$tag" >&2
        exit 2
    fi
    mkdir -- "$scratch/$tag"
    git -C "$repo" archive "$sha" docs/guides | tar -xf - -C "$scratch/$tag"
    args+=(--release "$tag=$scratch/$tag")
    printf '%s\t%s\n' "$tag" "$sha"
done

node "$script_dir/build-agent-docs-site.mjs" --latest "$latest" --out "$out" "${args[@]}"
