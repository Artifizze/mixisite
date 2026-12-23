#!/usr/bin/env bash
# Publica una versión de MixiSite en GitHub, con los zip para descargar.
#
# Uso: herramientas/publicar-version.sh
#
# Antes:
#   1. Subir MX_VERSION en mixisite/arranque.php (por ejemplo, a 0.7.0).
#   2. Escribir la nota en publicaciones/descargas/<versión>/NOTAS.md.
#   3. Hacer el commit y enviarlo (git push).
# El script arma los zip, prueba la instalación desde el zip de cada plantilla,
# crea la versión v<versión> en GitHub con los adjuntos y comprueba la descarga.
# Necesita gh con la sesión iniciada (gh auth login).
set -euo pipefail
RAIZ=$(cd "$(dirname "$0")/.." && pwd)
cd "$RAIZ"
V=$(grep -oP "MX_VERSION = '\K[^']+" mixisite/arranque.php)
D="publicaciones/descargas/$V"
REPO=$(git remote get-url origin | sed -E 's#(git@github.com:|https://github.com/)##; s#\.git$##')

[ -f "$D/NOTAS.md" ] || { echo "✗ Falta $D/NOTAS.md (la nota de la versión $V)."; exit 1; }
[ -z "$(git status --porcelain)" ] || { echo "✗ Hay cambios sin commit: primero commit y push."; exit 1; }
git fetch -q origin
[ "$(git rev-parse HEAD)" = "$(git rev-parse origin/main)" ] || { echo "✗ main no está enviado a GitHub: haga git push."; exit 1; }
if gh release view "v$V" --repo "$REPO" >/dev/null 2>&1; then echo "✗ Ya existe la versión v$V en GitHub."; exit 1; fi

python3 herramientas/empaquetar.py
for zip in "$D"/*.zip; do
  case "$(basename "$zip")" in mixisite-*) continue ;; esac
  herramientas/probar-instalar.sh "$zip"
done

adjuntos=("$D"/*.zip "$D/SHA256SUMS")
echo "Se publicará v$V en $REPO con: $(cd "$D" && ls ./*.zip SHA256SUMS | xargs)"
read -r -p "¿Publicar? (s/n) " r
[ "$r" = s ] || { echo "No se publicó nada."; exit 1; }
gh release create "v$V" --repo "$REPO" --target main --title "MixiSite $V" --notes-file "$D/NOTAS.md" --latest "${adjuntos[@]}"

# Comprobar lo que sirve GitHub
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
for f in "$D"/*.zip "$D/SHA256SUMS"; do
  curl -sfL -o "$T/$(basename "$f")" "https://github.com/$REPO/releases/latest/download/$(basename "$f")"
done
(cd "$T" && sha256sum -c SHA256SUMS)
echo "Listo: https://github.com/$REPO/releases/tag/v$V"
