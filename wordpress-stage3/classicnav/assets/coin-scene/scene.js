// Animated coin on velvet (WebGL, no libraries).
// coin.webp: photo, relief.webp: surface normals + height, plate.webp: cloth without the coin.
// If WebGL is missing or fails, the still picture stays visible and the page shows every chapter as plain text.
//
// Loading is staged: first the cloth and the first coin, then the coin of the next chapter, and the rest only
// when the visitor starts to move through the story. Smaller screens get files that match their size:
// *-768.webp for coins drawn under 720 device pixels, plate-tall.webp (the visible part of the cloth) for upright screens.
(() => {
const BASE = window.CLASSICNAV_SCENE_BASE || 'assets/coin-scene/';
// The first coin, then the coins of the story: real photos of shop items, kept in their own colours. rim: average colour near the edge. gain: exposure that matches the original photo.
const COINS = [
{ file: 'coin', gain: 1, rim: [0, 0, 0] },
{ file: 'face-ahmad', gain: 0.76, rim: [0.427, 0.406, 0.355] },
{ file: 'face-reza', gain: 0.68, rim: [0.238, 0.238, 0.223] },
{ file: 'face-mashhad', gain: 1.0, rim: [0.223, 0.177, 0.083] },
{ file: 'face-rial', gain: 0.7, rim: [0.452, 0.413, 0.346] }
];
const VERTEX = 'attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}';
const FRAGMENT = `
precision highp float;
uniform vec2 res,cen,anc,light;uniform float R,psc,pw,time,yaw,pit,lift,lum,busy,sweep,real,gain;uniform vec3 rimc;
uniform sampler2D plate,coin,relief;
float hash(vec2 p){return fract(sin(dot(p,vec2(12.9898,78.233)))*43758.5453);}
const float D=6.,H=.06;
vec3 toW(vec3 v){float c=cos(pit),s=sin(pit);v=vec3(v.x,c*v.y-s*v.z,s*v.y+c*v.z);c=cos(yaw);s=sin(yaw);return vec3(c*v.x+s*v.z,v.y,-s*v.x+c*v.z);}
vec3 toL(vec3 v){float c=cos(yaw),s=sin(yaw);v=vec3(c*v.x-s*v.z,v.y,s*v.x+c*v.z);c=cos(pit);s=sin(pit);return vec3(v.x,c*v.y+s*v.z,-s*v.y+c*v.z);}
vec3 shade(vec3 alb,vec3 N,vec3 P,float h,float glint){
 vec3 L=normalize(vec3(light,1.5)-P*.6),V=normalize(vec3(0.,0.,D)-P),Hh=normalize(L+V);
 float d=max(dot(N,L),0.),sp=max(dot(N,Hh),0.);
 vec3 tint=mix(vec3(1.,.86,.66),vec3(1.,.97,.93),real);
 vec3 c=alb*(.34+1.05*d);
 c+=tint*alb*pow(sp,14.)*.75+tint*pow(sp,70.)*(.16+.55*h);
 c+=tint*glint*(.10+1.5*h*h)*(.35+alb);
 return c;}
vec4 hit(vec2 p){
 vec3 O=vec3(0.,0.,D),C=vec3(0.,0.,lift),dir=normalize(vec3(p,0.)-O);
 vec3 o=toL(O-C),d=toL(dir);
 float side=o.z>0.?1.:-1.;
 float t=(side*H-o.z)/d.z;vec3 q=o+d*t;float r=length(q.xy);
 if(t>0.&&r<1.){
  vec2 uv=vec2(q.x*side,q.y);vec2 tc=vec2(.5+uv.x*.4955,.5-uv.y*.4955);
  vec3 a=texture2D(coin,tc).rgb,n=texture2D(relief,tc).rgb;a*=a*gain;
  n=mix(n,vec3(.5,.5,.44),real);
  vec3 nl=normalize(vec3((n.r-.5)*1.9*side,(n.g-.5)*1.9,side));
  float s=uv.x*.86+uv.y*.5-sweep;float g=exp(-s*s*26.);
  vec3 P=C+toW(q);
  vec3 c=shade(a,toW(nl),P,clamp((n.b-.42)*2.2,0.,1.),g);
  return vec4(c,1.-smoothstep(1.-.004,1.,r));}
 float A=dot(d.xy,d.xy),B=dot(o.xy,d.xy),Q=dot(o.xy,o.xy)-1.,disc=B*B-A*Q;
 if(A>1e-5&&disc>0.){t=(-B-sqrt(disc))/A;q=o+d*t;if(t>0.&&abs(q.z)<H){
  float an=atan(q.y,q.x),re=sin(an*170.);vec3 nl=normalize(vec3(q.xy,0.)+vec3(-q.y,q.x,0.)*re*.55);
  float rim=smoothstep(H*.72,H,abs(q.z));
  vec3 a=mix(mix(vec3(.17,.125,.085),rimc*.55,real)*(.75+.25*re),mix(vec3(.34,.26,.18),rimc,real),rim);
  return vec4(shade(a,toW(nl),C+toW(q),.35+.5*rim,0.),1.);}}
 return vec4(0.);}
void main(){
 vec2 f=vec2(gl_FragCoord.x,res.y-gl_FragCoord.y);
 vec2 p=(f-cen)/R;p.y=-p.y;
 vec2 w=vec2(sin(p.y*1.7+time*.50)+.5*sin(p.x*2.3-time*.37),cos(p.x*1.5+time*.43)+.5*sin(p.y*2.1+time*.31));
 vec2 uv=(anc+(f-cen)/psc+w*3.2)/vec2(pw,773.);
 vec3 b=texture2D(plate,clamp(uv,.001,.999)).rgb;b*=b;b=b*.96+vec3(.064,.0022,.0095);
 vec2 q=p-light*.62;
 float pool=exp(-dot(q,q)*.20);
 float fold=dot(b,vec3(.6,.2,.2));
 float sheen=.5+.5*sin(p.x*1.1-p.y*1.9+time*.42);
 b*=.62+1.35*pool+sheen*.55;b+=b*fold*2.2*pool;
 vec2 so=p+light*.085-vec2(0.,-.07)-vec2(0.,lift*.05);
 float wx=abs(cos(yaw))+H*1.6*abs(sin(yaw));
 float sd=length(so/vec2(max(wx,.07),1.));float soft=.16+lift*.5;
 b*=1.-.86*(1.-smoothstep(1.-soft*.55,1.+soft*1.5,sd))/(1.+lift*.7);
 vec3 c=b;float l=length(p),z=D-lift;
 if(l<D*1.008/sqrt(z*z-1.004)){
  float ls=length(p/vec2(max(abs(cos(yaw)),.2),1.));
  if(busy>.5||abs(ls-1.)<.13){vec4 s=vec4(0.);float e=.25/R;
   for(int i=0;i<4;i++){vec2 k=vec2(i==0||i==3?-1.:1.,i<2?-1.:1.)*e+vec2(i<2?e*.4:-e*.4,0.);vec4 h=hit(p+k);s+=vec4(h.rgb*h.a,h.a);}
   c=b*(1.-s.a*.25)+s.rgb*.25;}
  else{vec4 h=hit(p);c=mix(b,h.rgb,h.a);}}
 vec2 v=f/res-.5;c*=1.-dot(v,v)*.75;c*=lum;
 c=c/(1.+c*.22)*1.16;c=sqrt(max(c,0.));
 c+=(hash(f+fract(time)*61.)-.5)*.016;
 gl_FragColor=vec4(c,1.);}`;
const root = document.documentElement;
const calmly = matchMedia('(prefers-reduced-motion: reduce)');
const cv = document.querySelector('[data-coin-canvas]'), button = document.querySelector('[data-coin-spin]');

// Pictures are decoded away from the main thread where the browser can do that.
const picture = (url) => new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = url; });
const load = (name) => {
const url = BASE + name + '.webp';
if (!window.createImageBitmap || !window.fetch) return picture(url);
return fetch(url).then((r) => { if (!r.ok) throw new Error(url); return r.blob(); }).then((b) => createImageBitmap(b)).catch(() => picture(url));
};
const frame = () => new Promise((ok) => requestAnimationFrame(ok));

let started = false;
async function start() {
if (started) return; started = true;
const set = { alpha: false, antialias: false, powerPreference: 'high-performance' };
const gl2 = cv.getContext('webgl2', set), gl = gl2 || cv.getContext('webgl', set); if (!gl) throw new Error('no WebGL');
const info = gl.getExtension('WEBGL_debug_renderer_info');
const noGpu = /swiftshader|llvmpipe|software|basic render/i.test(info ? gl.getParameter(info.UNMASKED_RENDERER_WEBGL) : '');

// ---- sizes
const radius = (i) => { const r = window.coinRadius ? window.coinRadius(i, cv.clientWidth, cv.clientHeight) : 0; return r || Math.min(cv.clientHeight * .385, cv.clientWidth * .4); };
const density = () => Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(3.4e6 / (cv.clientWidth * cv.clientHeight || 1)));
const small = (i) => !!gl2 && radius(i) * 2 * density() <= 720; // without WebGL2 only 1024px (power of two) pictures can be smoothed
const upright = () => cv.clientWidth <= cv.clientHeight * 1.05;

// ---- the page never waits for the graphics card: pictures are uploaded one per frame and the first frame is shown once the card is really done.
const fence = gl2 ? () => gl.fenceSync(gl.SYNC_GPU_COMMANDS_COMPLETE, 0) : null;
async function settled() {
if (!fence) return; const mark = fence(); gl.flush();
for (let i = 0; i < 600 && !gl.isContextLost() && gl.getSyncParameter(mark, gl.SYNC_STATUS) !== gl.SIGNALED; i++) await frame();
gl.deleteSync(mark);
}
// Without a graphics card a frame takes long. It is drawn aside and copied to the page when ready; meanwhile scrolling and touch stay free.
const aside = noGpu && gl2 ? { box: gl.createFramebuffer(), paper: null, w: 0, h: 0, mark: null } : null;
function drawAside(w, h) {
if (!aside.paper || aside.w !== w || aside.h !== h) {
gl.deleteRenderbuffer(aside.paper); aside.paper = gl.createRenderbuffer(); aside.w = w; aside.h = h;
gl.bindRenderbuffer(gl.RENDERBUFFER, aside.paper); gl.renderbufferStorage(gl.RENDERBUFFER, gl.RGBA8, w, h);
gl.bindFramebuffer(gl.FRAMEBUFFER, aside.box); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.RENDERBUFFER, aside.paper);
}
gl.bindFramebuffer(gl.FRAMEBUFFER, aside.box); gl.viewport(0, 0, w, h);
}
// true: nothing is waiting any more
function showAside() {
if (!aside || !aside.mark) return true;
if (gl.getSyncParameter(aside.mark, gl.SYNC_STATUS) !== gl.SIGNALED) return false;
gl.deleteSync(aside.mark); aside.mark = null;
if (cv.width !== aside.w || cv.height !== aside.h) { cv.width = aside.w; cv.height = aside.h; }
gl.bindFramebuffer(gl.READ_FRAMEBUFFER, aside.box); gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, null);
gl.blitFramebuffer(0, 0, aside.w, aside.h, 0, 0, aside.w, aside.h, gl.COLOR_BUFFER_BIT, gl.NEAREST);
return true;
}

// ---- program. Compiled side by side with the downloads.
let pr, U;
const shader = (t, s) => { const o = gl.createShader(t); gl.shaderSource(o, s); gl.compileShader(o); gl.attachShader(pr, o); return o; };
const compile = () => { pr = gl.createProgram(); const o = [shader(gl.VERTEX_SHADER, VERTEX), shader(gl.FRAGMENT_SHADER, FRAGMENT)]; gl.bindAttribLocation(pr, 0, 'a'); gl.linkProgram(pr); return o; };
async function link(shaders) {
const wait = gl.getExtension('KHR_parallel_shader_compile');
for (let i = 0; wait && i < 600 && !gl.isContextLost() && !gl.getProgramParameter(pr, wait.COMPLETION_STATUS_KHR); i++) await frame();
if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) throw new Error(shaders.map((o) => gl.getShaderInfoLog(o)).join('\n'));
gl.useProgram(pr);
gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
gl.enableVertexAttribArray(0);
gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
U = {}; ['res', 'cen', 'anc', 'light', 'R', 'psc', 'pw', 'time', 'yaw', 'pit', 'lift', 'lum', 'busy', 'sweep', 'real', 'gain', 'rimc', 'plate', 'coin', 'relief'].forEach((n) => { U[n] = gl.getUniformLocation(pr, n); });
gl.uniform1i(U.plate, 0); gl.uniform1i(U.coin, 1); gl.uniform1i(U.relief, 2);
}

// ---- pictures
const aniso = gl.getExtension('EXT_texture_filter_anisotropic');
function texture(im, unit, mips) {
const tex = gl.createTexture(); gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(gl.TEXTURE_2D, tex);
gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, im); if (im.close) im.close();
gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
if (mips) { gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); if (aniso) gl.texParameterf(gl.TEXTURE_2D, aniso.TEXTURE_MAX_ANISOTROPY_EXT, 8); }
else gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
return tex;
}
// One record per picture: what is on the graphics card now, and what is on its way. A better size replaces a smaller one, never the other way round.
const have = {}, coming = {};
function need(key, name, rank, unit) {
if ((have[key] && have[key].rank >= rank) || (coming[key] && coming[key].rank >= rank)) return coming[key] ? coming[key].done : Promise.resolve();
const job = { rank }; coming[key] = job;
job.done = load(name).then((im) => {
if (coming[key] !== job || gl.isContextLost()) return;
const old = have[key], tex = texture(im, unit, unit > 0);
have[key] = { tex, rank }; coming[key] = null; if (old) gl.deleteTexture(old.tex);
if (unit !== 1) { gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(gl.TEXTURE_2D, tex); }
}).catch((e) => { if (coming[key] === job) coming[key] = null; if (!have[key]) throw e; });
return job.done;
}
const needPlate = () => { const part = upright(); return need('plate', part ? 'plate-tall' : 'plate', part ? 0 : 1, 0); };
const needRelief = () => { const s = small(0); return need('relief', s ? 'relief-768' : 'relief', s ? 0 : 1, 2); };
const needCoin = (i) => { const s = small(i); return need(i, COINS[i].file + (s ? '-768' : ''), s ? 0 : 1, 1); };
const quiet = (p) => p.catch(() => {});
// The coin of the next chapter is always ready before it is needed; until one arrives, the current coin simply stays.
let asked = '';
function stage(turn) {
const at = Math.round(turn), all = turn > .01, key = at + '/' + all; if (key === asked) return; asked = key;
const order = COINS.map((_, i) => i).filter((i) => all || i <= at + 1).sort((a, b) => Math.abs(a - at - .1) - Math.abs(b - at - .1));
order.reduce((p, i) => p.then(() => quiet(needCoin(i))), Promise.resolve());
}

async function prepare() {
const shaders = compile(), pictures = Promise.all([needPlate(), needCoin(0), needRelief()]); quiet(pictures);
await link(shaders); await pictures; await settled();
}
await prepare();

// ---- pace. A device that cannot keep up gets fewer pixels, not a jerky coin; with no graphics card at all the coin rests between the moves.
let level = noGpu ? 2 : 0, resting = noGpu, frames = 0, slow = 0, slowest = 0;
function pace(gap) {
if (gap > 1000 || noGpu) return;
frames++; if (gap > 40) slow++; if (gap > 110) slowest++;
if (frames < 40) return;
if (slow > 28) { if (level < 2) level++; else if (slowest > 28) resting = true; }
frames = slow = slowest = 0;
}

let mx = 0, my = 0, tx = 0, ty = 0, raf = 0, seen = true, born = performance.now() - (noGpu ? 1e5 : 0), k0 = -1e9, roll = 0, T = 0, last = performance.now(), drawn = '';
const ease = (x) => 1 - Math.pow(1 - x, 4);
const draw = (now) => {
if (!showAside()) return;
const cw = cv.clientWidth, ch = cv.clientHeight; if (!cw || !ch) return;
const pose = window.coinPose && window.coinPose(cw, ch);
const still = calmly.matches, dpr = Math.max(density() * [1, .8, .64][level], Math.min(density(), 1));
const w = Math.round(cw * dpr), h = Math.round(ch * dpr), resized = aside ? aside.w !== w || aside.h !== h : cv.width !== w || cv.height !== h;
const a = still ? 1 : Math.min((now - born) / 3400, 1), e = ease(a);
const b = still ? 1 : Math.min((now - k0) / 2600, 1), eb = ease(b);
const busy = a < 1 || b < 1 || roll > .01 || (pose && pose.turn % 1 > .001);
if (!busy && !resized) {
// Fast screens (120 Hz and more) do not need every frame while the coin only drifts.
if (now - last < 9.5) return;
if (resting && drawn === (drawn = [pose && pose.turn, Object.keys(have).map((k) => have[k].rank)].join())) return;
}
if (resized) { if (!aside) { cv.width = w; cv.height = h; gl.viewport(0, 0, w, h); } quiet(needPlate()); quiet(needRelief()); asked = ''; }
stage(pose ? pose.turn : 0);
const gap = now - last, dt = Math.min(gap / 1000, .1); last = now; T += dt; pace(gap);
mx += (tx - mx) * Math.min(dt * 3.2, 1); my += (ty - my) * Math.min(dt * 3.2, 1);
const wide = cw > ch * 1.05, cx = w * (pose ? pose.x : .5), cy = h * (pose ? pose.y : .5), hx = w * .5, hy = h * .5;
const R = pose ? pose.r * w / cw : Math.min(h * .385, w * .40);
const top = pose ? 0 : cv.getBoundingClientRect().top, sc = still || pose ? 0 : Math.min(Math.max(-top / ch, 0), 1); roll += (sc - roll) * Math.min(dt * 6, 1);
const pw = have.plate.rank ? 1800 : 800; // plate-tall.webp holds the first 800 of the 1800 units of cloth
const ax = wide ? (pose ? 655 : 556) : pose ? 370 : 285, ay = wide ? 382 : 330;
const psc = Math.max(hx / ax, hy / ay, (w - hx) / (pw - ax), (h - hy) / (773 - ay)) * 1.03;
const idle = still ? 0 : Math.min(Math.max((now - born - 2000) / 2500, 0), 1);
const drift = (pose ? pose.turn * Math.PI * 2 : 0) + idle * (Math.sin(T * .55) * .20 + mx * .34);
const yaw = (e - 1) * Math.PI * 3.5 + (eb - 1) * Math.PI * 4 + roll * Math.PI * 2 + drift;
// The coin is swapped exactly when it is seen edge-on, a quarter turn into each move.
let side = Math.min(Math.max(Math.floor(drift / (Math.PI * 2) + .75), 0), COINS.length - 1);
while (side && !have[side]) side--;
gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, have[side].tex);
gl.uniform1f(U.real, side ? 1 : 0); gl.uniform1f(U.gain, COINS[side].gain); gl.uniform3fv(U.rimc, COINS[side].rim);
const pit = (1 - e) * .5 + idle * (Math.sin(T * .41 + 1) * .07 + my * .24);
const lift = .22 + (1 - e) * 1.5 + Math.sin(Math.PI * Math.min(b, 1)) * .55 * (b < 1 ? 1 : 0) + idle * Math.sin(T * .7) * .04;
const cyc = (T % 6.5) / 6.5;
gl.uniform2f(U.res, w, h); gl.uniform2f(U.cen, cx, cy); gl.uniform2f(U.anc, ax + (cx - hx) / psc, ay + (cy - hy) / psc);
gl.uniform2f(U.light, still ? -.7 : -.55 + Math.sin(T * .37) * .95 + mx * 1.1, still ? .9 : .75 + Math.cos(T * .29) * .35 + my * -.8);
gl.uniform1f(U.R, R); gl.uniform1f(U.psc, psc); gl.uniform1f(U.pw, pw); gl.uniform1f(U.time, still ? 2 : T);
gl.uniform1f(U.yaw, yaw); gl.uniform1f(U.pit, pit); gl.uniform1f(U.lift, lift);
gl.uniform1f(U.lum, still ? 1 : .12 + .88 * Math.min((now - born) / 1800, 1));
gl.uniform1f(U.busy, busy ? 1 : 0); gl.uniform1f(U.sweep, still ? -3 : -1.7 + cyc * 6.5);
if (aside) drawAside(w, h);
gl.drawArrays(gl.TRIANGLES, 0, 3);
if (aside) { aside.mark = fence(); gl.flush(); }
};
const running = () => seen && !calmly.matches && !gl.isContextLost();
const loop = (now) => { raf = 0; if (gl.isContextLost()) return; draw(now); if (running()) raf = requestAnimationFrame(loop); };
const go = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(loop); } };
const move = (ev) => { if (!seen || ev.pointerType === 'touch') return; const r = cv.getBoundingClientRect(); if (!r.width) return; tx = ((ev.clientX - r.left) / r.width - .5) * 2; ty = ((ev.clientY - r.top) / r.height - .5) * 2; };
const ro = new ResizeObserver(go), io = new IntersectionObserver((x) => { seen = x[x.length - 1].isIntersecting; if (seen) go(); });
window.addEventListener('pointermove', move, { passive: true }); calmly.addEventListener('change', go); ro.observe(cv); io.observe(cv);
button.addEventListener('click', () => { const n = performance.now(); if (!calmly.matches && n - k0 > 2600 && n - born > 3400) k0 = n; });
// A phone short of memory may take the graphics back; when it returns them, the scene is built again.
cv.addEventListener('webglcontextlost', (ev) => ev.preventDefault());
cv.addEventListener('webglcontextrestored', () => { Object.keys(have).forEach((k) => delete have[k]); Object.keys(coming).forEach((k) => delete coming[k]); if (aside) { aside.box = gl.createFramebuffer(); aside.paper = aside.mark = null; aside.w = 0; } asked = drawn = ''; quiet(prepare().then(go)); });
draw(performance.now()); for (let i = 0; i < 600 && !gl.isContextLost() && !showAside(); i++) await frame();
cv.style.opacity = 1; root.classList.add('scene-on'); go();
}
// With «reduced motion» nothing is downloaded; if the visitor turns it off later, the film starts then.
const film = () => start().then(() => dispatchEvent(new Event('coin-scene-on')), () => { root.classList.remove('scene-on'); dispatchEvent(new Event('coin-scene-off')); });
if (!calmly.matches) film();
else calmly.addEventListener('change', () => { if (!calmly.matches) film(); });
})();
