const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '../../..');
const source = fs.readFileSync(path.join(root,'assets/front/js/wellness.js'),'utf8');
let changes=0, focused=0;
const select={value:'',dispatchEvent(event){assert.equal(event.type,'change');changes++;}};
const links=['women','periods','mind','environment','food','soil','pollution','water','sustainable','connections'].map(topic=>({
  getAttribute(name){assert.equal(name,'data-wellness-topic');return topic;},
  addEventListener(name,fn){assert.equal(name,'click');this.click=fn;}
}));
vm.runInNewContext(source, {document:{getElementById(){return select;},querySelectorAll(){return links;},querySelector(){return {focus(){focused++;}};}},Event:function(type){this.type=type;}});
for(const link of links){link.click();assert.equal(select.value,link.getAttribute('data-wellness-topic'));}
assert.equal(changes,10);assert.equal(focused,1);
vm.runInNewContext(source,{document:{getElementById(){return null;},querySelectorAll(){return [];},querySelector(){return null;}}});
const view=fs.readFileSync(path.join(root,'application/views/front/wellness.php'),'utf8');
assert(view.includes('1248900762855451'));
assert(!view.includes('787775496297748'),'Wellness must not also load the old shop pixel.');
assert(!view.includes("view('front/layout/header')"),'Shared shop header would load a second pixel.');
assert(view.includes('dx-wellness-logo-v1.png'),'Use the supplied Wellness logo, not the underwear shop logo.');
assert(fs.existsSync(path.join(root,'assets/front/media/dx-wellness-logo-v1.png')));
assert(!/fbq\([^;]*(?:email|mobile|name|topic|Lead)/i.test(view),'Do not send enquiry values to Meta.');
for(const target of ['topics','videos','contact','session-form','main']){assert(view.includes('id="'+target+'"'));}
for(const text of ['Watch My Videos','Book Your Session','Women','Watch, Learn &amp; Take the First Step Towards Better Wellness']){
  if(text!=='Women')assert(view.includes(text));
}
assert(view.includes('html_escape($error)')&&view.includes('$value($field)'),'Re-rendered user inputs must be escaped.');
const css=fs.readFileSync(path.join(root,'assets/front/css/wellness.css'),'utf8');
assert(css.includes('@media(max-width:767px)')&&css.includes('@media(prefers-reduced-motion:reduce)'));
for(const image of ['menopause','sports','spotting','work'])assert(fs.existsSync(path.join(root,'assets/front/media/dx-needs-'+image+'-v2.jpg')));
const routes=fs.readFileSync(path.join(root,'application/config/routes.php'),'utf8');
assert(routes.indexOf("$route['wellness.html']")<routes.indexOf("$route['(:any).(html)']"));
console.log('PASS: all 10 topic buttons select the right enquiry option; feedback focus; campaign pixel isolation; assets; route precedence; responsive styles.');
