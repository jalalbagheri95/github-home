#!/bin/sh
set -eu

version="${1:-}"
if ! printf '%s' "$version" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+$'; then
    echo "Usage: $0 X.Y.Z" >&2
    exit 2
fi

tag="v$version"
if ! git rev-parse -q --verify "refs/tags/$tag" >/dev/null; then
    echo "Git tag $tag does not exist." >&2
    exit 1
fi
if ! git diff --quiet || ! git diff --cached --quiet; then
    echo "Working tree has uncommitted changes. Commit the release first." >&2
    exit 1
fi

mkdir -p release
output="release/github-home-$version.zip"
if [ "$version" = "1.0.5" ]; then
    # One-time bootstrap compatibility: v1.0.4's updater only accepts assets/css and assets/js.
    # These static assets are already present on v1.0.4 installations; the new allowlist
    # becomes active as soon as config/updater.php from this release is installed.
    git archive --format=zip --output="$output" "$tag" -- . ':(exclude)assets/favicon.svg' ':(exclude)assets/images/**'
else
    git archive --format=zip --output="$output" "$tag"
fi
unzip -t "$output" >/dev/null
php scripts/validate-release.php "$output"
sha256sum "$output"
printf 'Release package created: %s\n' "$output"
