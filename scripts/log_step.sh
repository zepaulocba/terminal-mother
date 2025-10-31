#!/usr/bin/env bash
set -e
msg="$*"
ts="$(date '+%Y-%m-%d %H:%M')"
echo "- [$ts] $msg" >> docs/logbook/log.md
git add docs/logbook/log.md
git commit -m "docs(logbook): $msg"
