# Choisit un PHP >= 8.3 ayant toutes les extensions de Laravel. À « sourcer » : définit $PHP.
# Sur o2switch (CloudLinux), /usr/local/bin/php suit la version et les extensions choisies dans
# cPanel > Sélectionner une version de PHP ; les binaires /opt/alt/* n'ont que les extensions par défaut.
REQUIRED_EXT="ctype curl dom fileinfo filter mbstring openssl pdo_mysql session tokenizer xml"
PHP=""
PHP_MISSING=""
for c in "$(command -v php 2>/dev/null || true)" /usr/local/bin/php /usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php85/usr/bin/php; do
  [ -n "$c" ] && [ -x "$c" ] || continue
  "$c" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null || continue
  missing=$("$c" -r 'echo implode(" ", array_filter(explode(" ", $argv[1]), fn ($e) => ! extension_loaded($e)));' "$REQUIRED_EXT" 2>/dev/null)
  if [ -z "$missing" ]; then PHP=$c; break; fi
  [ -n "$PHP_MISSING" ] || PHP_MISSING="$c ($("$c" -r 'echo PHP_VERSION;')) : manque $missing"
done
