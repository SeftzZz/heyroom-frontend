"""Two-app private member integration; disposable backend storage and HTTP sessions."""
import os,subprocess,tempfile,time,socket,json,urllib.request,urllib.error,http.cookiejar,hmac,hashlib,uuid
from pathlib import Path
front=Path(__file__).resolve().parents[1];back=Path(os.environ.get('HEYROOM_BACKEND_PATH','/workspace/heyroom-backend'))
php=[os.environ.get('HEYROOM_PHP','php')]
if os.environ.get('HEYROOM_PHP_INI'):php+=['-c',os.environ['HEYROOM_PHP_INI']]
def port():
 with socket.socket() as s:s.bind(('127.0.0.1',0));return s.getsockname()[1]
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def req(c,url,data=None,headers=None):
 try:
  with c.open(urllib.request.Request(url,json.dumps(data).encode() if data is not None else None,{'Content-Type':'application/json',**(headers or {})}),timeout=15) as r:return r.status,json.loads(r.read()),r.headers
 except urllib.error.HTTPError as e:
  raw=e.read()
  try:raw=json.loads(raw)
  except:pass
  return e.code,raw,e.headers
with tempfile.TemporaryDirectory(prefix='heyroom-private-') as tmp, tempfile.TemporaryFile() as log:
 for name in ['session','cache','logs']:Path(tmp,name).mkdir()
 key='test-only-key-'+uuid.uuid4().hex+uuid.uuid4().hex
 bport,fport=port(),port();bu=f'http://127.0.0.1:{bport}/';fu=f'http://127.0.0.1:{fport}/'
 be={**os.environ,'CI_ENVIRONMENT':'development','CMS_TEST_WRITEPATH':tmp,'app.baseURL':bu,'membersync.sharedKey':key}
 fe={**os.environ,'CI_ENVIRONMENT':'development','app.baseURL':fu,'membersync.sharedKey':key,'publishedcontent.baseURL':bu,'publishedcontent.cacheSeconds':'0'}
 setup=r'''require 'tests/bootstrap.php';$r=new App\Libraries\CmsRepository();foreach($r->modules() as $n=>$m){if($m['public']){$s=$r->read($n);$r->save($n,null,$s['revision'],'test','publish');}}'''
 subprocess.run(php+['-r',setup],cwd=back,env=be,check=True)
 servers=[subprocess.Popen(php+['-S',f'127.0.0.1:{p}','-t','public','vendor/codeigniter4/framework/system/rewrite.php'],cwd=root,env=env,stdout=log,stderr=log) for p,root,env in [(bport,back,be),(fport,front,fe)]]
 try:
  for url in [bu,fu]:
   for _ in range(60):
    try:urllib.request.urlopen(url,timeout=1).close();break
    except urllib.error.HTTPError:break
    except urllib.error.URLError:time.sleep(.1)
  a,b,c=client(),client(),client()
  status,anon,_=req(a,fu+'member-api/snapshot');assert status==200,(status,anon)
  assert anon['user'] is None and anon['bookings']==[] and anon['applications']==[] and not anon['loyalty']['profiles']
  csrf=anon['csrf']
  status,_,_=req(a,fu+'member-api/register',{'name':'A','email':'a@example.test','phone':'081234567890','password':'Test-member-123'});assert status==403,status
  status,_,_=req(a,fu+'member-api/register',{}, {'X-HeyRoom-CSRF':csrf,'Origin':'https://evil.example'});assert status==403
  def post(c,action,data,csrf):
   status,result,headers=req(c,fu+'member-api/'+action,data,{'X-HeyRoom-CSRF':csrf,'Origin':fu.rstrip('/')});assert status==200,(action,status,result);assert 'token' not in result;assert 'no-store' in headers['Cache-Control'],str(headers);return result
  post(a,'register',{'name':'Member A','email':'a@example.test','phone':'081234567890','password':'Test-member-123'},csrf)
  _,snap,_=req(a,fu+'member-api/snapshot');aid=snap['user']['id'];assert snap['user']['name']=='Member A' and 'password' not in json.dumps(snap).lower()
  _,anon2,_=req(b,fu+'member-api/snapshot');csrf2=anon2['csrf']
  post(b,'register',{'name':'Member B','email':'b@example.test','phone':'081234567890','password':'Test-member-123'},csrf2)
  post(a,'profile',{'name':'Updated A','phone':'081111111111','city':'Bogor','status':'inactive','id':snap['user']['id']},csrf)
  status,_,_=req(a,bu+'api/v1/member/snapshot',{});assert status==401,status
  # Valid HMAC without a member token still cannot read another account.
  nonce=uuid.uuid4().hex;stamp=str(int(time.time()));body=b'{}';sig=hmac.new(key.encode(),('snapshot\n'+stamp+'\n'+nonce+'\n').encode()+body,hashlib.sha256).hexdigest()
  head={'X-HeyRoom-Time':stamp,'X-HeyRoom-Nonce':nonce,'X-HeyRoom-Signature':sig}
  status,x,_=req(c,bu+'api/v1/member/snapshot',{},head);assert status==200 and x['user'] is None and not x['bookings']
  status,_,_=req(c,bu+'api/v1/member/snapshot',{},head);assert status==422,status
  # Authoritative totals ignore the customer's supplied total/status/userId.
  start=time.strftime('%Y-%m-%d',time.localtime(time.time()+86400*40));end=time.strftime('%Y-%m-%d',time.localtime(time.time()+86400*42))
  order={'requestKey':uuid.uuid4().hex,'hotelId':1,'checkin':start,'checkout':end,'rooms':[{'id':'superior','quantity':1,'guests':2,'price':1}], 'breakfast':True,'promoCode':'HEYROOM10','total':1,'status':'confirmed','userId':'member-demo','contact':{'name':'Guest','email':'a@example.test','phone':'081234567890','request':''}}
  saved=post(a,'booking',order,csrf);bid=saved['id'];row=next(r for r in saved['bookings'] if r['id']==bid)
  assert row['total']==1620000 and row['status']=='pending' and row['userId']==aid,row
  again=post(a,'booking',order,csrf);assert again['id']==bid and len(again['bookings'])==1
  bad={**order,'requestKey':uuid.uuid4().hex,'rooms':[{'id':'superior','quantity':99,'guests':2}]}
  status,_,_=req(a,fu+'member-api/booking',bad,{'X-HeyRoom-CSRF':csrf});assert status==422,status
  app={'requestKey':uuid.uuid4().hex,'ownerName':'Owner','email':'a@example.test','phone':'081234567890','hotelName':'Hotel A','city':'Bogor','province':'Jawa Barat','address':'Jalan Contoh','roomCount':12,'operatingStatus':'operating','service':'operator','notes':'Initial assessment','consent':'on','stage':'agreement','userId':'member-demo'}
  saved=post(a,'application',app,csrf);pid=saved['id'];assert saved['applications'][0]['stage']=='submitted'
  assert post(a,'application',app,csrf)['id']==pid
  _,other,_=req(b,fu+'member-api/snapshot');assert not other['applications'] and not other['bookings'] and other['user']['id']!=aid
  # Same CMS draft modules are visible in dashboard and changes return to the member.
  edit=r'''require 'tests/bootstrap.php';$r=new App\Libraries\CmsRepository();$uid=$argv[1];$bid=$argv[2];$pid=$argv[3];$r->mutate('member-bookings',function($rows)use($bid){foreach($rows as &$row)if($row['id']===$bid)$row['status']='confirmed';return $rows;},'admin');$r->mutate('property-applications',function($rows)use($pid){foreach($rows as &$row)if($row['id']===$pid)$row['stage']='review';return $rows;},'admin');$r->mutate('loyalty',function($v)use($uid){$v['profiles'][]=['userId'=>$uid,'points'=>300,'nights'=>3];return $v;},'admin');$r->mutate('payments',function($v)use($bid){$v[]=['id'=>'PAY-TEST','bookingId'=>$bid,'provider'=>'manual','reference'=>'TEST','amount'=>1620000,'status'=>'verified-manual','note'=>'PRIVATE FINANCE NOTE','recordedAt'=>gmdate('c')];return $v;},'admin');'''
  subprocess.run(php+['-r',edit,aid,bid,pid],cwd=back,env=be,check=True)
  _,updated,_=req(a,fu+'member-api/snapshot');assert updated['bookings'][0]['status']=='confirmed' and updated['applications'][0]['stage']=='review' and updated['loyalty']['profiles'][0]['points']==300
  assert updated['payments'][0]['status']=='verified-manual' and 'PRIVATE FINANCE NOTE' not in json.dumps(updated)
  # Confirmed bookings reduce public availability without exposing member/order identifiers.
  _,bundle,_=req(c,bu+'api/v1/site');stock=[r for r in bundle['modules']['availability'] if r['hotelId']==1 and r['roomTypeId']=='superior' and r['from']==start]
  assert stock and stock[-1]['availableRooms']==4 and bid not in json.dumps(bundle) and aid not in json.dumps(bundle)
  too_many={**order,'requestKey':uuid.uuid4().hex,'rooms':[{'id':'superior','quantity':5,'guests':5}]}
  status,error,_=req(a,fu+'member-api/booking',too_many,{'X-HeyRoom-CSRF':csrf});assert status==422 and error['error']=='rooms-unavailable',(status,error)
  missing_consent={**app,'requestKey':uuid.uuid4().hex,'consent':False}
  status,error,_=req(a,fu+'member-api/application',missing_consent,{'X-HeyRoom-CSRF':csrf});assert status==422 and error['error']=='consent-required'
  # Export an actual private API snapshot for static rendering QA only, outside the repos.
  if os.environ.get('MEMBER_SYNC_QA_DIR'):
   qa=Path(os.environ['MEMBER_SYNC_QA_DIR']);(qa/'member-api').mkdir(parents=True,exist_ok=True)
   (qa/'member-api'/'snapshot').write_text(json.dumps({**updated,'csrf':'qa-only'}))
   for endpoint,file in [('member','member-preview.html'),('register','register-preview.html')]:
    with urllib.request.urlopen(fu+endpoint) as response:doc=response.read().decode()
    import html,re
    doc=html.unescape(doc).replace(fu,'/')
    doc=re.sub(r'<script[^>]*id="debugbar_loader"[^>]*>.*?</script>','',doc,flags=re.S)
    (qa/file).write_text(doc)
  # Cross-device sign-in, logout, member deactivation.
  _,fresh,_=req(c,fu+'member-api/snapshot');csrf3=fresh['csrf'];post(c,'login',{'email':'a@example.test','password':'Test-member-123'},csrf3)
  _,cross,_=req(c,fu+'member-api/snapshot');assert cross['user']['name']=='Updated A' and cross['bookings'][0]['id']==bid
  post(a,'logout',{},csrf);_,out,_=req(a,fu+'member-api/snapshot');assert out['user'] is None
  deactivate=r'''require 'tests/bootstrap.php';(new App\Libraries\CmsRepository())->mutate('members',function($rows)use($argv){foreach($rows as &$u)if($u['id']===$argv[1])$u['status']='inactive';return $rows;},'admin');'''
  subprocess.run(php+['-r',deactivate,aid],cwd=back,env=be,check=True)
  _,inactive,_=req(c,fu+'member-api/snapshot');assert inactive['user'] is None and not inactive['bookings']
  status,_,_=req(c,fu+'data/members.json');assert status==404
  print('Passed private sync: registration/login, CSRF/HMAC/replay, cross-device identity, ownership isolation, server pricing, idempotency, dashboard status/payment/loyalty, logout and deactivation.')
 except:
  log.seek(0);print(log.read().decode()[-6000:]);raise
 finally:
  for s in servers:s.terminate();s.wait(timeout=10)
