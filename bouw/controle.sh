#!/usr/bin/env bash
# Controles voor elke pull request en elke release:
# php -l op alle PHP, node --check op eigen JS, de losse tests in tests/.
set -euo pipefail
cd "$(dirname "$0")/.."
fout=0
while IFS= read -r -d '' f; do
  php -l "$f" >/dev/null || { echo "php -l faalt: $f"; fout=1; }
done < <(find . -name '*.php' -not -path './.git/*' -not -path './vendor/*' -print0)
while IFS= read -r -d '' f; do
  node --check "$f" || { echo "node --check faalt: $f"; fout=1; }
done < <(find assets bouw -name '*.js' -not -path 'assets/vendor/*' -not -name '*.min.js' -print0)
for t in tests/*.php; do
  case "$t" in *-wp.php) continue ;; esac
  if ! uit=$(php "$t" 2>&1); then echo "Test faalt: $t"; echo "$uit" | tail -20; fout=1; else echo "OK  $t: $(echo "$uit" | tail -1)"; fi
done
node tests/sws-header.js || fout=1
node tests/sws-ontwerp5.js || fout=1
node tests/whatsapp.js || fout=1
node tests/home-randen.js || fout=1
node tests/home-contact.js || fout=1
node tests/home-opening.js || fout=1
node tests/home-team.js || fout=1
node tests/dienst-opening.js || fout=1
node tests/dienst-inhoud.js || fout=1
node tests/detail-inhoud.js || fout=1
node tests/detail-opening.js || fout=1
node tests/dienst-contact.js || fout=1
node tests/contact-invoer.js || fout=1
node tests/datumkeuze.js || fout=1
exit $fout
