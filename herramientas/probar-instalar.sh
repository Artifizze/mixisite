#!/usr/bin/env bash
# Prueba la instalación y la recuperación sin terminal (llave por FTP) sobre una
# copia limpia de una plantilla, sin usuarios, con el servidor de PHP.
# Uso: herramientas/probar-instalar.sh [paquete.zip | plantilla]
#   Sin nada, prueba la plantilla oficio. Con un nombre (vitrina), esa plantilla.
#   Con un zip de empaquetar.py, prueba exactamente lo que se descarga.
set -u
RAIZ=$(cd "$(dirname "$0")/.." && pwd)
T=$(mktemp -d)
trap 'kill $PID 2>/dev/null; rm -rf "$T"' EXIT
if [ $# -ge 1 ] && [ "${1%.zip}" != "$1" ]; then
  mkdir "$T/zip" && unzip -q "$1" -d "$T/zip" && mv "$T/zip"/* "$T/cuenta"
else
  cp -rL "$RAIZ/plantillas/${1:-oficio}" "$T/cuenta"
fi
C="$T/cuenta"
# Una foto cualquiera del contenido de ejemplo, para ver que se sirve.
FOTO=$(cd "$C/public_html" && find medios -name '*.webp' ! -name '*-m.webp' | sort | head -1)
rm -rf "$C/datos/usuarios.json"* "$C/datos/historial" "$C/datos/registro" "$C/datos/sesiones" "$C/datos/correo.php" "$C/herramientas"
PUERTO=$((20000 + RANDOM % 20000))
(cd "$C" && exec php -S 127.0.0.1:$PUERTO -t public_html public_html/index.php >"$T/servidor.log" 2>&1) & PID=$!
sleep 0.7
U="http://127.0.0.1:$PUERTO/editor"
ok=0; mal=0
prueba() { if [ "$2" = "$3" ]; then ok=$((ok+1)); else mal=$((mal+1)); echo "✗ $1: esperaba «$3», obtuve «$2»"; fi; }
contiene() { if grep -q -- "$3" <<<"$2"; then ok=$((ok+1)); else mal=$((mal+1)); echo "✗ $1: falta «$3»"; fi; }
codigo() { curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$T/$1" -c "$T/$1" "${@:2}"; }
csrf() { curl -s -b "$T/$1" -c "$T/$1" "$U/$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
enviar() { local j=$1 r=$2; shift 2; local t; t=$(csrf "$j" "$r"); curl -s -o "$T/r.html" -w '%{http_code} %{redirect_url}' -b "$T/$j" -c "$T/$j" --form-string "csrf=$t" "$@" "$U/$r"; }

# 0. El sitio se ve aunque el editor no esté instalado
prueba "sitio" "$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PUERTO/")" "200"
prueba "foto" "$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PUERTO/$FOTO")" "200"

# 1. Sin usuarios, todo lleva a la instalación
prueba "editor sin usuarios" "$(codigo a "$U/")" "303 $U/instalar/"
prueba "entrar sin usuarios" "$(codigo a "$U/entrar/")" "303 $U/instalar/"
prueba "recuperar sin usuarios" "$(codigo a "$U/recuperar/")" "303 $U/instalar/"
h=$(curl -s -b "$T/a" -c "$T/a" "$U/instalar/")
contiene "comprobaciones" "$h" "comprobacion--bien"
contiene "sin correo: aviso" "$h" "comprobacion--ojo"
contiene "instrucciones de la llave" "$h" "llave.txt"
if grep -q 'name="frase"' <<<"$h"; then mal=$((mal+1)); echo "✗ formulario visible sin llave"; else ok=$((ok+1)); fi

# 2. Sin llave, o con una llave mala, no se instala
printf 'corta' >"$C/datos/llave.txt"
enviar a instalar/ --form-string frase=corta --form-string usuario=webmaster --form-string clave=una-clave-larga --form-string repetir=una-clave-larga >/dev/null
contiene "frase corta" "$(cat "$T/r.html")" "demasiado corta"
printf '\xEF\xBB\xBFel gato duerme en la azotea\r\n' >"$C/datos/llave.txt"   # con BOM y fin de línea de Windows
h=$(curl -s -b "$T/a" -c "$T/a" "$U/instalar/")
contiene "formulario con llave" "$h" 'name="frase"'
prueba "frase equivocada" "$(enviar a instalar/ --form-string 'frase=el perro duerme' --form-string usuario=webmaster --form-string clave=una-clave-larga --form-string repetir=una-clave-larga)" "422 "
contiene "mensaje frase" "$(cat "$T/r.html")" "no coincide"
prueba "claves distintas" "$(enviar a instalar/ --form-string 'frase=el gato duerme en la azotea' --form-string usuario=webmaster --form-string clave=una-clave-larga --form-string repetir=otra-clave-larga)" "422 "
prueba "usuario inválido" "$(enviar a instalar/ --form-string 'frase=el gato duerme en la azotea' --form-string usuario=Ab --form-string clave=una-clave-larga --form-string repetir=una-clave-larga)" "422 "
prueba "clave con el usuario" "$(enviar a instalar/ --form-string 'frase=el gato duerme en la azotea' --form-string usuario=webmaster --form-string clave=webmaster-1234 --form-string repetir=webmaster-1234)" "422 "
prueba "sin CSRF" "$(curl -s -o /dev/null -w '%{http_code}' -b "$T/a" -c "$T/a" --form-string 'frase=el gato duerme en la azotea' "$U/instalar/")" "400"
t=$(csrf a instalar/); rm "$C/datos/llave.txt"   # la llave desaparece entre la página y el envío
curl -s -o "$T/r.html" -b "$T/a" -c "$T/a" --form-string "csrf=$t" --form-string 'frase=el gato duerme en la azotea' --form-string usuario=webmaster --form-string clave=una-clave-larga --form-string repetir=una-clave-larga "$U/instalar/"
contiene "llave borrada a mitad" "$(cat "$T/r.html")" "No se encontró datos/llave.txt"
printf 'el gato duerme en la azotea' >"$C/datos/llave.txt"
[ ! -f "$C/datos/usuarios.json" ] && ok=$((ok+1)) || { mal=$((mal+1)); echo "✗ se creó usuarios.json antes de tiempo"; }

# 3. Instalación correcta
prueba "instalar" "$(enviar a instalar/ --form-string 'frase=el gato duerme en la azotea' --form-string usuario=webmaster --form-string 'nombre=La Webmaster' --form-string clave=una-clave-larga --form-string repetir=una-clave-larga)" "303 $U/?instalado=1"
[ ! -f "$C/datos/llave.txt" ] && ok=$((ok+1)) || { mal=$((mal+1)); echo "✗ llave.txt no se borró"; }
prueba "usuarios.json" "$(php -r 'echo json_decode(file_get_contents($argv[1]),true)["usuarios"][0]["rol"];' "$C/datos/usuarios.json")" "webmaster"
h=$(curl -s -b "$T/a" -c "$T/a" "$U/?instalado=1")
contiene "panel tras instalar" "$h" "quedó instalado"
prueba "instalar otra vez" "$(codigo a "$U/instalar/")" "303 $U/"
prueba "instalar sin sesión" "$(codigo b "$U/instalar/")" "303 $U/"
prueba "editor ya instalado" "$(codigo b "$U/")" "303 $U/entrar/"

# 4. Crear un editor del sitio desde Usuarios funciona con la instalación nueva
prueba "alta siteman" "$(enviar a usuarios/ --form-string accion=agregar --form-string usuario=cliente --form-string 'nombre=El Cliente' | cut -c1-3)" "200"
prueba "dos usuarios" "$(php -r 'echo count(json_decode(file_get_contents($argv[1]),true)["usuarios"]);' "$C/datos/usuarios.json")" "2"

# 5. Recuperar la clave del webmaster
contiene "enlace recuperar" "$(curl -s -b "$T/b" -c "$T/b" "$U/entrar/")" "recuperar/"
h=$(curl -s -b "$T/b" -c "$T/b" "$U/recuperar/")
contiene "recuperar sin llave" "$h" "llave.txt"
printf 'otra frase secreta del gato\n' >"$C/datos/llave.txt"
h=$(curl -s -b "$T/a" -c "$T/a" "$U/")
contiene "aviso llave en el panel" "$h" "Todavía existe"
prueba "recuperar frase mala" "$(enviar b recuperar/ --form-string 'frase=no es' --form-string clave=nueva-clave-larga --form-string repetir=nueva-clave-larga)" "422 "
prueba "recuperar" "$(enviar b recuperar/ --form-string 'frase=otra frase secreta del gato' --form-string clave=nueva-clave-larga --form-string repetir=nueva-clave-larga)" "303 $U/?recuperado=1"
[ ! -f "$C/datos/llave.txt" ] && ok=$((ok+1)) || { mal=$((mal+1)); echo "✗ llave.txt no se borró al recuperar"; }
contiene "panel tras recuperar" "$(curl -s -b "$T/b" -c "$T/b" "$U/?recuperado=1")" "<strong>webmaster</strong>"
prueba "sesión vieja cerrada" "$(codigo a "$U/")" "303 $U/entrar/"
prueba "entrar con la clave vieja" "$(enviar c entrar/ --form-string usuario=webmaster --form-string clave=una-clave-larga)" "422 "
prueba "entrar con la clave nueva" "$(enviar c entrar/ --form-string usuario=webmaster --form-string clave=nueva-clave-larga)" "303 $U/"

# 6. Límite de intentos con la llave: 5 fallos bloquean
printf 'una frase larga de prueba\n' >"$C/datos/llave.txt"
for i in 1 2 3 4 5; do enviar d recuperar/ --form-string "frase=mala $i" --form-string clave=x-clave-larga-1 --form-string repetir=x-clave-larga-1 >/dev/null; done
enviar d recuperar/ --form-string 'frase=una frase larga de prueba' --form-string clave=x-clave-larga-1 --form-string repetir=x-clave-larga-1 >/dev/null
contiene "bloqueo tras 5 fallos" "$(cat "$T/r.html")" "Demasiados intentos"
rm -f "$C/datos/llave.txt"

# 7. Un hospedaje que no sirve: medios/ sin escritura impide instalar
mv "$C/datos/usuarios.json" "$T/usuarios.json"
chmod 555 "$C/public_html/medios"
h=$(curl -s -b "$T/e" -c "$T/e" "$U/instalar/")
contiene "medios sin escritura" "$h" "comprobacion--mal"
if grep -q 'name="frase"' <<<"$h"; then mal=$((mal+1)); echo "✗ formulario con hospedaje bloqueado"; else ok=$((ok+1)); fi
chmod 755 "$C/public_html/medios"

if grep -qi 'fatal\|warning' "$T/servidor.log"; then mal=$((mal+1)); echo "✗ errores de PHP:"; grep -i 'fatal\|warning' "$T/servidor.log" | head; fi
echo "probar-instalar: $ok bien, $mal mal"
[ $mal -eq 0 ]
