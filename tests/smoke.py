"""HTTP integration checks. Requires PHP on PATH (or HEYROOM_PHP/HEYROOM_PHP_INI)."""
import os,subprocess,tempfile,time,urllib.request,urllib.error,json,re,socket
from pathlib import Path
root=Path(__file__).resolve().parent.parent
php=[os.environ.get('HEYROOM_PHP','php')]
if os.environ.get('HEYROOM_PHP_INI'):php+=['-c',os.environ['HEYROOM_PHP_INI']]
with socket.socket() as sock:
 sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
base=f'http://127.0.0.1:{port}/'
env=dict(os.environ,CI_ENVIRONMENT='testing')
# CI configuration environment overrides use dot-separated keys.
env['app.baseURL']=base
env['publishedcontent.baseURL']='http://127.0.0.1:1/'
env['publishedcontent.cacheSeconds']='0'
def request(path):
 try:
  with urllib.request.urlopen(base+path) as r:return r.status,r.read(),r.headers
 except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
with tempfile.TemporaryFile() as log:
 proc=subprocess.Popen(php+['-S',f'127.0.0.1:{port}','-t','public','vendor/codeigniter4/framework/system/rewrite.php'],cwd=root,env=env,stdout=log,stderr=log)
 try:
  for _ in range(60):
   try:request('');break
   except urllib.error.URLError:time.sleep(.1)
  else:raise RuntimeError('PHP server did not start')
  pages={'':'searchForm','booking':'bookingForm','login':'authForm','register':'authForm','member':'loyaltyOverview','partners':'propertyForm'}
  # partners uses a concrete existing DOM hook, checked below.
  pages['partners']='apply'
  for page,hook in pages.items():
   for path in [page,('index' if not page else page)+'.html']:
    status,body,_=request(path+'?hotel=hotel-2&checkin=2026-11-10&checkout=2026-11-12')
    assert status==200,(path,status,body[:1000])
    html=body.decode()
    assert hook in html,(path,hook,html[:2000])
    assert '<?' not in html,path
    assert '<base' not in html,path
    assert len(re.findall(r'<header\b',html))==1,path
    for asset in re.findall(r'(?:src|href)="([^"]+)"',html):
     if asset.startswith(base): assert request(asset[len(base):])[0]==200,asset
  class NoRedirect(urllib.request.HTTPRedirectHandler):
   def redirect_request(self,*args):return None
  opener=urllib.request.build_opener(NoRedirect())
  query='hotel=2&checkin=2026-11-10&checkout=2026-11-12&returnTo=booking.html%3Fhotel%3D2&promo=a%2Bb'
  for old,new in [('index.html',''),*[(p+'.html',p) for p in ['booking','login','register','member','partners']]]:
   try:
    opener.open(base+old+'?'+query)
    raise AssertionError('Expected redirect: '+old)
   except urllib.error.HTTPError as redirect:
    assert redirect.code==301,(old,redirect.code)
    assert redirect.headers['Location']==base+new+'?'+query,(old,redirect.headers['Location'])
  for old,new in [('index.html',''),*[(p+'.html',p) for p in ['booking','login','register','member','partners']]]:
   try:
    opener.open(urllib.request.Request(base+old+'?'+query,method='HEAD'))
    raise AssertionError('Expected HEAD redirect: '+old)
   except urllib.error.HTTPError as redirect:
    assert redirect.code==301,('HEAD',old,redirect.code)
    assert redirect.headers['Location']==base+new+'?'+query
    assert redirect.read()==b''
  for page in ['', 'booking', 'login', 'register', 'member', 'partners', 'data/hotels.json']:
   with opener.open(urllib.request.Request(base+page,method='HEAD')) as response:
    assert response.status==200,('HEAD',page,response.status)
    assert response.read()==b''
  for f in (root/'app/Data').glob('*.json'):
   status,body,headers=request('data/'+f.name)
   if f.stem not in ['hotels','promos','hero-slides','hotel-partners','partner-content']:
    assert status==404,(f,status)
    continue
   assert status==200,(f,status,body[:1000])
   expected={'hero-slides':{'slides':[]},'partner-content':{'statuses':[],'services':[],'models':[],'stages':[],'faq':[]}}.get(f.stem,[])
   assert json.loads(body)==expected,(f,body)
   assert headers['X-HeyRoom-Content']=='unavailable',headers
   assert 'application/json' in headers['Content-Type']
  for path in ['data/unknown.json','data/env.json','app/Config/App.php','.env','env','vendor/autoload.php','data/MEMBER-DATA.md']:
   assert request(path)[0]==404,path
  status,body,_=request('assets/heyroom-logo.png')
  assert status==200 and body.startswith(b'\x89PNG'),status
  print('Passed: GET/HEAD canonical pages and six legacy 301 redirects with exact queries, assets, JSON endpoints and blocked paths.')
 finally:
  proc.terminate();proc.wait(timeout=10)
  if proc.returncode not in [0,-15]:
   log.seek(0);print(log.read().decode())

