const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '../../..');
const source = fs.readFileSync(path.join(root,'assets/front/js/wellness.js'),'utf8');
let changes=0, focused=0;
const select={value:'',dispatchEvent(event){assert.equal(event.type,'change');changes++;}};
const links=['women','mind','food','soil','pollution','sustainable'].map(topic=>({
  getAttribute(name){assert.equal(name,'data-wellness-topic');return topic;},
  addEventListener(name,fn){assert.equal(name,'click');this.click=fn;}
}));
const rail={clientWidth:350,moves:[],scrollBy(options){this.moves.push(options);}};
const directions=[-1,1].map(direction=>({
  getAttribute(){return String(direction);},addEventListener(name,fn){assert.equal(name,'click');this.click=fn;}
}));
const players=Array.from({length:5},()=>({paused:false,pauses:0,addEventListener(name,fn){assert.equal(name,'play');this.play=fn;},pause(){this.paused=true;this.pauses++;}}));
const mobile={value:'',message:'',setCustomValidity(message){this.message=message;},addEventListener(name,fn){this[name]=fn;}};
vm.runInNewContext(source, {document:{
  getElementById(id){return {'w-topic':select,'w-reel-track':rail,'w-mobile':mobile}[id]||null;},
  querySelectorAll(selector){return {'[data-wellness-topic]':links,'[data-reel-direction]':directions,'[data-wellness-reel]':players}[selector]||[];},
  querySelector(){return {focus(){focused++;}};}
},window:{matchMedia(){return {matches:true};}},Event:function(type){this.type=type;}});
for(const link of links){link.click();assert.equal(select.value,link.getAttribute('data-wellness-topic'));}
assert.equal(changes,6);assert.equal(focused,1);
directions[0].click();directions[1].click();
assert.equal(rail.moves[0].left,-280);assert.equal(rail.moves[1].left,280);
assert(rail.moves.every(move=>move.behavior==='auto'),'Reduced-motion setting must be respected.');
players[0].play();assert.equal(players[0].pauses,0);assert(players.slice(1).every(player=>player.pauses===1));
for(const value of ['9876543210','+91 98765 43210','0091-9876543210','09876543210','1234567890','(98765) 43210']){
  mobile.value=value;mobile.input();assert.equal(mobile.message,'','Valid server-supported phone rejected: '+value);
}
for(const value of ['abc','12','1111111111','+44 9876543210','9876543210abc','1'.repeat(25)]){
  mobile.value=value;mobile.change();assert(mobile.message,'Invalid phone accepted: '+value);
}
mobile.value='';mobile.input();assert.equal(mobile.message,'','Native required validation handles an empty field.');
vm.runInNewContext(source,{document:{getElementById(){return null;},querySelectorAll(){return [];},querySelector(){return null;}}});
const view=fs.readFileSync(path.join(root,'application/views/front/wellness.php'),'utf8');
assert(view.includes('1248900762855451'));
assert(!view.includes('787775496297748'),'Wellness must not also load the old shop pixel.');
assert(!view.includes("view('front/layout/header')"),'Shared shop header would load a second pixel.');
assert(view.includes('dx-wellness-logo-v1.png'),'Use the supplied Wellness logo, not the underwear shop logo.');
assert(fs.existsSync(path.join(root,'assets/front/media/dx-wellness-logo-v1.png')));
assert(!/fbq\([^;]*(?:email|mobile|name|topic|Lead)/i.test(view),'Do not send enquiry values to Meta.');
for(const target of ['topics','videos','contact','session-form','main']){assert(view.includes('id="'+target+'"'));}
for(const text of ['Watch My Videos','Book Your Session','Women','Watch, Learn &amp; Take the First Step Towards Better Wellness &ndash; Book Your Session Today!']){
  if(text!=='Women')assert(view.includes(text));
}
assert(view.includes('html_escape($error)')&&view.includes('$value($field)'),'Re-rendered user inputs must be escaped.');
assert(view.includes('preload="none"')&&view.includes('playsinline')&&!view.includes('autoplay'),'Reels load on demand and never autoplay.');
assert(view.includes('silent (no sound)')&&/'number' => '02'[^\n]*'silent' => TRUE/.test(view),'The original five-second silent clip must be labelled.');
assert(!view.includes('dx-needs-'),'Use the supplied footage instead of generated lifestyle photos.');
assert(view.includes('Select format'),'Short placeholder should fit the format control.');
// Topics are grouped on the page: every model topic must appear once, and only once.
const model=fs.readFileSync(path.join(root,'application/models/Wellness_model.php'),'utf8');
const keys=[...model.split('const TOPICS')[1].split(');\n')[0].matchAll(/^\s*'([a-z]+)' => array\(/gm)].map(m=>m[1]).sort();
const grouped=[...view.matchAll(/'topics' => array\(([^)]*)\)/g)].flatMap(m=>m[1].match(/[a-z]+/g)).sort();
assert.equal(keys.length,6);assert.deepEqual(grouped,keys,'Topic groups must cover all six topics exactly once.');
assert(view.includes('data-wellness-topic="<?php echo $key; ?>"'));
for(const number of ['01','02','03','04','05']){assert(view.includes("'number' => '"+number+"'"),'All five reels are on the page.');}
for(const file of [...view.matchAll(/'([a-z0-9-]+\.(?:jpg|png))'/g)].map(m=>m[1]).filter(f=>f!=='dx-wellness-logo-v1.png')){
  assert(fs.existsSync(path.join(root,'assets/front/media/wellness',file)),'Missing image: '+file);
}
// Wording the client supplied.
const plain=view.replace(/’/g,"'").replace(/&amp;/g,'&');
for(const text of ["Better Health. <em>Brighter Tomorrows.</em>","Pooja Aneja is the Founder of DEXTE Wellness, working to create awareness around women's health, sustainable living, food quality and environmental wellbeing.",'Explore short, insightful videos on health, lifestyle, food systems and environmental awareness.','customised awareness and educational sessions for:','Corporate Organisations','Educational Institutions','Community Groups',"Women's Wellness Programmes",'A Healthier Future Starts With Awareness.','Corporate & Institutional Enquiry','name="enquiry_for"']){
  assert(plain.includes(text),'Client wording missing: '+text);
}
const pillars=["'Women's Health'","'Food, Lifestyle & Sustainable Living'","'Environment & Future Generations'"].map(title=>plain.indexOf(title));
assert(pillars[0]>0&&pillars[0]<pillars[1]&&pillars[1]<pillars[2],"Women's health leads the three pillars.");
const css=fs.readFileSync(path.join(root,'assets/front/css/wellness.css'),'utf8');
for(const font of [...css.matchAll(/url\("\.\.\/([^"]+)"\)/g)].map(m=>m[1])){assert(fs.existsSync(path.join(root,'assets/front',font)),'Missing font: '+font);}
assert(css.includes('@media(max-width:767px)')&&css.includes('@media(prefers-reduced-motion:reduce)'));
for(const number of ['01','02','03','04','05']){
  assert(fs.existsSync(path.join(root,'assets/front/media/wellness/dexte-wellness-reel-'+number+'.mp4')));
  assert(fs.existsSync(path.join(root,'assets/front/media/wellness/dexte-wellness-reel-'+number+'.jpg')));
}
const routes=fs.readFileSync(path.join(root,'application/config/routes.php'),'utf8');
assert(routes.indexOf("$route['wellness.html']")<routes.indexOf("$route['(:any).(html)']"));
console.log('PASS: all 6 topics; five local reels; single-player audio; reel navigation/reduced motion; phone validation; feedback focus; pixel isolation; source footage; routes and responsive rules (DOM fixtures).');
