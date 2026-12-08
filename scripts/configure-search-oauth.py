#!/usr/bin/env python3
"""Seal a GSC refresh credential using PHP/OpenSSL; no secrets on command line."""
import base64
import getpass
import json
import os
from pathlib import Path
import subprocess
import tempfile

root = Path(__file__).resolve().parent.parent
env = root / ".env.portfolio"
directory = root / ".google-credentials"
if not env.is_file():
    raise SystemExit("Missing .env.portfolio")
if os.geteuid() != 0:
    raise SystemExit("Run as root on the deployment host")
directory.mkdir(mode=0o750, exist_ok=True)
os.chown(directory, 0, 33)
directory.chmod(0o750)
client_id = input("OAuth client ID: ").strip()
secret = getpass.getpass("OAuth client secret: ").strip()
refresh = getpass.getpass("OAuth refresh token: ").strip()
if not client_id.endswith(".apps.googleusercontent.com") or not secret or not refresh:
    raise SystemExit("Invalid OAuth inputs")
key = base64.b64encode(os.urandom(32)).decode()
payload = json.dumps({"client_id":client_id,"client_secret":secret,"refresh_token":refresh})
php = r'''
$d=json_decode(stream_get_contents(STDIN),true,16,JSON_THROW_ON_ERROR);
$key=base64_decode($d["key"],true);$nonce=random_bytes(12);$tag="";
$cipher=openssl_encrypt($d["payload"],"aes-256-gcm",$key,OPENSSL_RAW_DATA,$nonce,$tag,"home:gsc:oauth:v1",16);
if($cipher===false||strlen($tag)!==16)exit(1);
echo base64_encode("\x01".$nonce.$tag.$cipher);
'''
# Run PHP in the already deployed API image; stdin never appears in command arguments.
sealed = subprocess.run(["docker","exec","-i","-u","www-data","portfolio-backend-api-1","php","-r",php],input=json.dumps({"key":key,"payload":payload}),text=True,capture_output=True,check=True).stdout.strip()
if not sealed:
    raise SystemExit("Encryption failed")
def atomic(path, content, mode, gid):
    fd, tmp = tempfile.mkstemp(dir=path.parent)
    try:
        with os.fdopen(fd,"w") as f:
            f.write(content)
        os.chown(tmp,0,gid)
        os.chmod(tmp,mode)
        os.replace(tmp,path)
    finally:
        if os.path.exists(tmp): os.unlink(tmp)
atomic(directory/"search-oauth.enc", sealed+"\n",0o640,33)
updates={"HOME_GSC_ENABLED":"1","HOME_GSC_AUTH_MODE":"oauth","HOME_GSC_SITE":"https://bro-world.tech/","HOME_GSC_TOKEN_KEY":key}
lines=[line for line in env.read_text().splitlines() if line.split("=",1)[0].strip() not in updates]
atomic(env,"\n".join(lines)+"\n"+"\n".join(k+"="+v for k,v in updates.items())+"\n",0o600,0)
print("OAuth credentials encrypted. Recreate API container to load configuration.")
