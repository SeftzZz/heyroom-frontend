"""Runs both CI4 apps on temporary local ports to test the real read-only integration."""
import html as html_module
import os,subprocess,tempfile,time,socket,urllib.request,urllib.error,json,re,shutil
from pathlib import Path
root=Path(__file__).resolve().parent.parent
backend=Path(os.environ.get('HEYROOM_BACKEND_PATH','/workspace/heyroom-backend'))
php=[os.environ.get('HEYROOM_PHP','php')]
if os.environ.get('HEYROOM_PHP_INI'):php+=['-c',os.environ['HEYROOM_PHP_INI']]
def port():
 with socket.socket() as sock:sock.bind(('127.0.0.1',0));return sock.getsockname()[1]
def request(url):
 try:
  with urllib.request.urlopen(url,timeout=10) as r:return r.status,r.read(),r.headers
 except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
with tempfile.TemporaryDirectory(prefix='heyroom-sync-') as tmp:
 for name in ['session','cache','logs']:Path(tmp,name).mkdir()
 backport,frontport=port(),port();back=f'http://127.0.0.1:{backport}/';front=f'http://127.0.0.1:{frontport}/'
 env=dict(os.environ,CI_ENVIRONMENT='development',CMS_TEST_WRITEPATH=tmp)
 env['app.baseURL']=back
 setup="""require 'tests/bootstrap.php';
$r=new App\\Libraries\\CmsRepository();
foreach($r->modules() as $name=>$meta){
 if(!$meta['public'])continue;
 $s=$r->read($name);$data=$s['draft'];
 if($name==='hotels'){$data[0]['name']='CMS LIVE HOTEL';$data[1]['active']=false;}
 if($name==='translations'){$data['homepage']['id']['hotelTitle']='CMS LIVE HEADING';}
 if($name==='hero-slides'){$data['slides'][0]['title']['id']='CMS LIVE SLIDE';}
 if($name==='booking-settings'){$data['breakfast']['pricePerGuest']=75000;}
 if($name==='pages'){$data['legal']['privacy']['id']='<p>CMS PRIVACY</p>';}
 if($name==='availability'){$data=[['id'=>'block-1','hotelId'=>1,'roomTypeId'=>'superior','from'=>'2026-11-10','to'=>'2026-11-12','blocked'=>true,'availableRooms'=>0,'note'=>'PRIVATE OPERATIONS NOTE']];}
 $r->save($name,$data,0,'sync-test');$r->save($name,null,1,'sync-test','publish');
}
"""
 subprocess.run(php+['-r',setup],cwd=backend,env=env,check=True)
 with tempfile.TemporaryFile() as log:
  b=subprocess.Popen(php+['-S',f'127.0.0.1:{backport}','-t','public','vendor/codeigniter4/framework/system/rewrite.php'],cwd=backend,env=env,stdout=log,stderr=log)
  fe=dict(os.environ,CI_ENVIRONMENT='development');fe['app.baseURL']=front;fe['publishedcontent.baseURL']=back;fe['publishedcontent.cacheSeconds']='0'
  f=subprocess.Popen(php+['-S',f'127.0.0.1:{frontport}','-t','public','vendor/codeigniter4/framework/system/rewrite.php'],cwd=root,env=fe,stdout=log,stderr=log)
  try:
   for base in [back,front]:
    for _ in range(60):
     try:request(base);break
     except urllib.error.URLError:time.sleep(.1)
   status,html,headers=request(front)
   assert status==200 and headers['X-HeyRoom-Content']=='live',(status,headers)
   body=html.decode()
   for marker in ['CMS LIVE HOTEL','CMS LIVE HEADING','CMS LIVE SLIDE','75000']:assert marker in body,marker
   assert 'PRIVATE OPERATIONS NOTE' not in body
   assert 'passwordHash' not in body and 'member@heyroom.test' not in body
   s,data,headers=request(front+'data/hotels.json');rows=json.loads(data)
   assert s==200 and rows[0]['name']=='CMS LIVE HOTEL' and len(rows)==7
   assert request(front+'privacy')[0]==200
   assert request(front+'login')[0]==200
   s,data,_=request(back+'api/v1/site');bundle=json.loads(data)['modules']
   assert 'note' not in bundle['availability'][0]
   for name in ['members','member-bookings','loyalty','payments','property-applications','integrations']:assert name not in bundle,name
   if os.environ.get('CMS_SYNC_QA_DIR'):
    qa=Path(os.environ['CMS_SYNC_QA_DIR']);qa.mkdir(parents=True,exist_ok=True)
    for endpoint,file in [('', 'index.html'),('booking?hotel=1','booking-preview.html'),('partners','partners-preview.html'),('login','login-preview.html')]:
     doc=request(front+endpoint)[1].decode()
     doc=html_module.unescape(doc).replace(front,'/')
     doc=re.sub(r'<script[^>]*id="debugbar_loader"[^>]*>.*?</script>','',doc,flags=re.S)
     (qa/file).write_text(doc)
    for item in (root/'public').iterdir():
     if item.is_dir():shutil.copytree(item,qa/item.name,dirs_exist_ok=True)
     elif item.suffix in ['.js','.css']:shutil.copyfile(item,qa/item.name)
    (qa/'data').mkdir(exist_ok=True)
    for item in (root/'app/Data').glob('*.json'):
     status,body,_=request(front+'data/'+item.name)
     if status==200:(qa/'data'/item.name).write_bytes(body)
   # A new draft must never be visible before publication.
   draft="""require 'tests/bootstrap.php';$r=new App\\Libraries\\CmsRepository();$s=$r->read('hotels');$d=$s['draft'];$d[0]['name']='DRAFT MUST STAY PRIVATE';$r->save('hotels',$d,$s['revision'],'test');"""
   subprocess.run(php+['-r',draft],cwd=backend,env=env,check=True)
   assert b'DRAFT MUST STAY PRIVATE' not in request(front+'data/hotels.json')[1]
   assert b'CMS LIVE HOTEL' in request(front+'data/hotels.json')[1]
   # If dashboard is offline, preserve last known published content.
   b.terminate();b.wait(timeout=10)
   s,data,h=request(front+'data/hotels.json')
   assert s==200 and h['X-HeyRoom-Content']=='stale' and b'CMS LIVE HOTEL' in data,(s,h)
   print('Passed integration: published hotel/room data, inactive filtering, slide/copy/settings, legal page, inventory projection, private/draft isolation and stale fallback.')
  finally:
   if b.poll() is None:b.terminate();b.wait(timeout=10)
   f.terminate();f.wait(timeout=10)
