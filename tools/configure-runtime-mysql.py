#!/usr/bin/env python3
"""Create a new private connection file. Never activates a driver or touches an existing file."""
import argparse,getpass,json,os,re,tempfile
from pathlib import Path
p=argparse.ArgumentParser();p.add_argument('--scope',required=True,choices=['backend','frontend']);p.add_argument('--output',required=True);a=p.parse_args()
out=Path(a.output).resolve();root=Path(__file__).resolve().parents[1]
if out.exists() or out.is_symlink():p.error('File sudah ada. Gunakan path baru; konfigurasi tidak ditimpa.')
if out.is_relative_to(root.parent):p.error('File koneksi harus berada di luar webroot aplikasi.')
host=input('Host [127.0.0.1]: ').strip() or '127.0.0.1';port=input('Port [3306]: ').strip() or '3306';db=input(f'Database [heyroom_{a.scope}_production]: ').strip() or f'heyroom_{a.scope}_production';user=input(f'Username [heyroom_{a.scope}]: ').strip() or f'heyroom_{a.scope}';password=getpass.getpass('Password: ')
if not re.fullmatch(r'[A-Za-z0-9_.:-]+',host) or not port.isdigit() or not 1<=int(port)<=65535 or not re.fullmatch(r'[A-Za-z0-9_]+_production',db) or not user or not password:p.error('Host/port/database/user/password tidak valid; database harus berakhiran _production.')
if password!=getpass.getpass('Ulangi password: '):p.error('Password tidak sama.')
out.parent.mkdir(parents=True,exist_ok=True,mode=0o700)
fd=os.open(out,os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o600)
with os.fdopen(fd,'w') as f:json.dump({'purpose':'heyroom-runtime','scope':a.scope,'dsn':f'mysql:host={host};port={port};dbname={db};charset=utf8mb4','user':user,'password':password},f)
print(f'Koneksi privat siap: {out}. Belum ada impor atau pengalihan backend.')
