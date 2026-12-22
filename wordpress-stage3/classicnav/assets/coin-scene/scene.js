// Animated coin on velvet (WebGL, no libraries).
// coin.webp: photo, relief.webp: surface normals + height, plate.webp: cloth without the coin.
// If WebGL is missing or fails, the still picture under the canvas stays visible.
(() => {
const BASE = window.CLASSICNAV_SCENE_BASE || 'assets/coin-scene/';
// The next coins of the story: real photos of shop items, kept in their own colours. rim: average colour near the edge. gain: exposure that matches the original photo.
const FACES = [
{ file: 'face-ahmad.webp', gain: 0.76, rim: [0.427, 0.406, 0.355] },
{ file: 'face-reza.webp', gain: 0.68, rim: [0.238, 0.238, 0.223] },
{ file: 'face-mashhad.webp', gain: 1.0, rim: [0.223, 0.177, 0.083] },
{ file: 'face-rial.webp', gain: 0.7, rim: [0.452, 0.413, 0.346] }
];
// Browsers refuse WebGL textures from file://, so a double-clicked page reads embedded copies instead.
const sources = () => location.protocol !== 'file:'
? Promise.resolve({ plate: BASE + 'plate.webp', coin: BASE + 'coin.webp', relief: BASE + 'relief.webp' })
: new Promise((ok, no) => { const e = document.createElement('script'); e.src = BASE + 'embedded.js'; e.onload = () => ok(window.COIN_SCENE); e.onerror = no; document.head.append(e); });
async function start(cv, button) {
const gl = cv.getContext('webgl', { antialias: false, alpha: false, powerPreference: 'high-performance' }); if (!gl) return;
const load = (u) => new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = u; });
const src = await sources();
const pics = await Promise.all([src.plate, src.coin, src.relief].map(load));
const sh = (t, s) => { const o = gl.createShader(t); gl.shaderSource(o, s); gl.compileShader(o); if (!gl.getShaderParameter(o, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(o)); return o; };
const pr = gl.createProgram();
gl.attachShader(pr, sh(gl.VERTEX_SHADER, 'attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}'));
gl.attachShader(pr, sh(gl.FRAGMENT_SHADER, `
precision highp float;
uniform vec2 res,cen,anc,light;uniform float R,psc,time,yaw,pit,lift,lum,busy,sweep,real,gain;uniform vec3 rimc;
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
 vec2 uv=(anc+(f-cen)/psc+w*3.2)/vec2(1800.,773.);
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
 vec3 c=b;float l=length(p);
 if(l<1.75){
  float ls=length(p/vec2(max(abs(cos(yaw)),.2),1.));
  if(busy>.5||abs(ls-1.)<.13){vec4 s=vec4(0.);float e=.25/R;
   for(int i=0;i<4;i++){vec2 k=vec2(i==0||i==3?-1.:1.,i<2?-1.:1.)*e+vec2(i<2?e*.4:-e*.4,0.);vec4 h=hit(p+k);s+=vec4(h.rgb*h.a,h.a);}
   c=b*(1.-s.a*.25)+s.rgb*.25;}
  else{vec4 h=hit(p);c=mix(b,h.rgb,h.a);}}
 vec2 v=f/res-.5;c*=1.-dot(v,v)*.75;c*=lum;
 c=c/(1.+c*.22)*1.16;c=sqrt(max(c,0.));
 c+=(hash(f+fract(time)*61.)-.5)*.016;
 gl_FragColor=vec4(c,1.);}`));
gl.linkProgram(pr); gl.useProgram(pr);
gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
gl.enableVertexAttribArray(0); gl.bindAttribLocation(pr, 0, 'a');
gl.vertexAttribPointer(gl.getAttribLocation(pr, 'a'), 2, gl.FLOAT, false, 0, 0);
const aniso = gl.getExtension('EXT_texture_filter_anisotropic');
pics.forEach((im, i) => {
gl.activeTexture(gl.TEXTURE0 + i); gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, im);
gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
if (i) { gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); if (aniso) gl.texParameterf(gl.TEXTURE_2D, aniso.TEXTURE_MAX_ANISOTROPY_EXT, 8); }
else gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
gl.uniform1i(gl.getUniformLocation(pr, ['plate', 'coin', 'relief'][i]), i);
});
const U = {}; ['res', 'cen', 'anc', 'light', 'R', 'psc', 'time', 'yaw', 'pit', 'lift', 'lum', 'busy', 'sweep', 'real', 'gain', 'rimc'].forEach((n) => { U[n] = gl.getUniformLocation(pr, n); });
// Other faces load after the first coin is on screen; until one arrives, the current coin simply stays.
gl.activeTexture(gl.TEXTURE1); const faces = [gl.getParameter(gl.TEXTURE_BINDING_2D)];
const loadFaces = () => FACES.forEach((face, i) => load(BASE + face.file).then((im) => {
const tex = gl.createTexture(); gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, tex);
gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, im);
gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
if (aniso) gl.texParameterf(gl.TEXTURE_2D, aniso.TEXTURE_MAX_ANISOTROPY_EXT, 8);
faces[i + 1] = tex;
}).catch(() => {}));
const mq = matchMedia('(prefers-reduced-motion: reduce)');
let mx = 0, my = 0, tx = 0, ty = 0, raf = 0, seen = true, born = performance.now(), k0 = -1e9, roll = 0, T = 0, last = born;
const ease = (x) => 1 - Math.pow(1 - x, 4);
const draw = (now) => {
const cw = cv.clientWidth, ch = cv.clientHeight; if (!cw || !ch) return;
const pose = window.coinPose && window.coinPose(cw, ch);
const still = mq.matches, dpr = Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(3.4e6 / (cw * ch)));
const w = Math.round(cw * dpr), h = Math.round(ch * dpr);
if (cv.width !== w || cv.height !== h) { cv.width = w; cv.height = h; gl.viewport(0, 0, w, h); }
const dt = Math.min((now - last) / 1000, .1); last = now; T += dt;
mx += (tx - mx) * Math.min(dt * 3.2, 1); my += (ty - my) * Math.min(dt * 3.2, 1);
const wide = cw > ch * 1.05, cx = w * (pose ? pose.x : .5), cy = h * (pose ? pose.y : .5), hx = w * .5, hy = h * .5;
const R = pose ? pose.r * w / cw : Math.min(h * .385, w * .40);
const top = cv.getBoundingClientRect().top, sc = still || pose ? 0 : Math.min(Math.max(-top / ch, 0), 1); roll += (sc - roll) * Math.min(dt * 6, 1);
const ax = wide ? (pose ? 655 : 556) : pose ? 370 : 285, ay = wide ? 382 : 330;
const psc = Math.max(hx / ax, hy / ay, (w - hx) / (1800 - ax), (h - hy) / (773 - ay)) * 1.03;
const a = still ? 1 : Math.min((now - born) / 3400, 1), e = ease(a);
const b = still ? 1 : Math.min((now - k0) / 2600, 1), eb = ease(b);
const idle = still ? 0 : Math.min(Math.max((now - born - 2000) / 2500, 0), 1);
const drift = (pose ? pose.turn * Math.PI * 2 : 0) + idle * (Math.sin(T * .55) * .20 + mx * .34);
const yaw = (e - 1) * Math.PI * 3.5 + (eb - 1) * Math.PI * 4 + roll * Math.PI * 2 + drift;
// The coin is swapped exactly when it is seen edge-on, a quarter turn into each move.
let side = Math.min(Math.max(Math.floor(drift / (Math.PI * 2) + .75), 0), FACES.length);
while (side && !faces[side]) side--;
gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, faces[side]);
gl.uniform1f(U.real, side ? 1 : 0); gl.uniform1f(U.gain, side ? FACES[side - 1].gain : 1); gl.uniform3fv(U.rimc, side ? FACES[side - 1].rim : [0, 0, 0]);
const pit = (1 - e) * .5 + idle * (Math.sin(T * .41 + 1) * .07 + my * .24);
const lift = .22 + (1 - e) * 1.5 + Math.sin(Math.PI * Math.min(b, 1)) * .55 * (b < 1 ? 1 : 0) + idle * Math.sin(T * .7) * .04;
const cyc = (T % 6.5) / 6.5;
gl.uniform2f(U.res, w, h); gl.uniform2f(U.cen, cx, cy); gl.uniform2f(U.anc, ax + (cx - hx) / psc, ay + (cy - hy) / psc);
gl.uniform2f(U.light, still ? -.7 : -.55 + Math.sin(T * .37) * .95 + mx * 1.1, still ? .9 : .75 + Math.cos(T * .29) * .35 + my * -.8);
gl.uniform1f(U.R, R); gl.uniform1f(U.psc, psc); gl.uniform1f(U.time, still ? 2 : T);
gl.uniform1f(U.yaw, yaw); gl.uniform1f(U.pit, pit); gl.uniform1f(U.lift, lift);
gl.uniform1f(U.lum, still ? 1 : .12 + .88 * Math.min((now - born) / 1800, 1));
gl.uniform1f(U.busy, a < 1 || b < 1 || roll > .01 || (pose && pose.turn % 1 > .001) ? 1 : 0); gl.uniform1f(U.sweep, still ? -3 : -1.7 + cyc * 6.5);
gl.drawArrays(gl.TRIANGLES, 0, 3);
};
const loop = (now) => { raf = 0; draw(now); if (!mq.matches && seen) raf = requestAnimationFrame(loop); };
const go = () => { if (!raf) { last = performance.now(); raf = requestAnimationFrame(loop); } };
const move = (ev) => { const r = cv.getBoundingClientRect(); if (ev.pointerType === 'touch' || !r.width) return; tx = ((ev.clientX - r.left) / r.width - .5) * 2; ty = ((ev.clientY - r.top) / r.height - .5) * 2; };
const ro = new ResizeObserver(go), io = new IntersectionObserver((x) => { seen = x[x.length - 1].isIntersecting; if (seen) go(); });
window.addEventListener('pointermove', move); mq.addEventListener('change', go); ro.observe(cv); io.observe(cv);
button.addEventListener('click', () => { const n = performance.now(); if (!mq.matches && n - k0 > 2600 && n - born > 3400) k0 = n; });
draw(performance.now()); cv.style.opacity = 1; document.documentElement.classList.add('scene-on'); go(); loadFaces();
}
start(document.querySelector('[data-coin-canvas]'), document.querySelector('[data-coin-spin]')).catch(() => {}).then(() => { if (!document.documentElement.classList.contains('scene-on')) dispatchEvent(new Event('coin-scene-off')); });
})();
