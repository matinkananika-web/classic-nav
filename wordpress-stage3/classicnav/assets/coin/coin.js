// سکه‌ی تعاملی بالای صفحه‌ی اصلی (WebGL، بدون کتابخانه).
//
// - نورپردازی و مخمل همان است که در فیلم موزه (coin-scene/scene.js)؛ ولی این‌جا دو روی سکه عکس‌های واقعی یک کالا هستند
//   و برجستگی‌ها از روشنی و تیرگی همان عکس‌ها ساخته می‌شود تا نور با چرخیدن سکه روی نقش‌ها حرکت کند.
// - حرکت افقی انگشت سکه را می‌چرخاند. حرکت عمودی مال خود صفحه است: touch-action آن را به مرورگر می‌سپارد و هیچ
//   رویدادی جلوی اسکرول را نمی‌گیرد.
// - بدون WebGL یا با «کاهش حرکت»، عکس همان سکه می‌ماند و با زدن روی آن پشت و رو می‌شود.
(() => {
  const hero = document.querySelector('[data-coin-hero]');
  if (!hero) return;
  const canvas = hero.querySelector('canvas'), photo = hero.querySelector('[data-coin-photo]');
  const spin = hero.querySelector('[data-coin-spin]'), sideName = hero.querySelector('[data-coin-side]');
  const calm = matchMedia('(prefers-reduced-motion: reduce)');
  const faces = [{ srcset: photo.srcset, label: photo.dataset.label }, { srcset: photo.dataset.back, label: photo.dataset.backLabel }];
  const FACING = Math.PI, clamp = (v, a, b) => Math.min(Math.max(v, a), b);

  let shown = 0;
  // تا کسی به سکه دست نزده، راهنما می‌ماند؛ بعد از آن نام همان رویی که دیده می‌شود.
  function showSide(side) {
    if (side === shown) return;
    shown = side;
    if (hero.classList.contains('is-touched')) sideName.textContent = faces[side].label;
  }
  function touched() {
    if (hero.classList.contains('is-touched')) return;
    hero.classList.add('is-touched');
    sideName.textContent = faces[shown].label;
  }

  // گوشی اول دو عکس سبک می‌گیرد تا سکه زود دیده شود. اینجا عکس‌های کامل خواسته می‌شوند؛ عکس سبک تا رسیدنشان می‌ماند.
  const arriving = new Map();
  function sharpen() {
    hero.querySelectorAll('[data-coin-first]').forEach(first => {
      const img = first.parentElement.querySelector('img');
      if (matchMedia(first.media).matches) arriving.set(img, new Promise(ok => { img.addEventListener('load', ok, { once: true }); img.addEventListener('error', ok, { once: true }); }));
      first.remove();
    });
  }
  const full = async img => { await arriving.get(img); await img.decode().catch(() => {}); return img.currentSrc; };

  /* ---- حالت ساده ---- */
  let live = false;
  spin.addEventListener('click', event => {
    if (live && event.detail) return; // با موس و انگشت، خود حرکت تصمیم می‌گیرد؛ این‌جا فقط صفحه‌کلید و حالت ساده.
    touched();
    if (live) return flip(1);
    sharpen();
    showSide(1 - shown);
    photo.srcset = faces[shown].srcset;
  });

  /* ---- حرکت: زاویه و سرعت، با وزن و توقف نرم ---- */
  let yaw = -FACING * 2.6, speed = 0, pitch = .5, aim = 0, held = false, touchedAt = -1e9;
  function flip(way) { aim = (Math.round(yaw / FACING) + way) * FACING; touchedAt = performance.now(); wake(); }
  function physics(dt) {
    if (held) return;
    if (aim === null) {
      speed *= Math.exp(-1.25 * dt); // اصطکاک: سکه‌ی سنگین کم‌کم می‌ایستد
      if (Math.abs(speed) < 2.6) aim = Math.round((yaw + speed * .42) / FACING) * FACING; // و رو به بیننده آرام می‌گیرد
    } else {
      speed += (-9 * (yaw - aim) - 4.3 * speed) * dt;
    }
    yaw += speed * dt;
  }

  let radius = 1; // شعاع سکه، پیکسل صفحه
  let start = null, trail = [];
  spin.addEventListener('pointerdown', event => {
    if (!live || (event.pointerType === 'mouse' && event.button)) return;
    start = { x: event.clientX, y: event.clientY, yaw, at: event.timeStamp, moved: false };
    trail = [[event.timeStamp, event.clientX]];
    if (event.pointerType === 'mouse') spin.setPointerCapture(event.pointerId);
  });
  spin.addEventListener('pointermove', event => {
    if (!start) return;
    const dx = event.clientX - start.x;
    if (!start.moved) {
      if (Math.abs(dx) < 5) return;
      start.moved = true; start.x = event.clientX; start.yaw = yaw; held = true; aim = null; touched();
      return;
    }
    yaw = start.yaw + dx / (radius * .82);
    trail.push([event.timeStamp, event.clientX]);
    while (trail.length > 2 && event.timeStamp - trail[0][0] > 90) trail.shift();
    touchedAt = performance.now(); wake();
  });
  function release(event) {
    if (!start) return;
    if (start.moved) {
      const [t0, x0] = trail[0], [t1, x1] = trail[trail.length - 1];
      const still = event.timeStamp - t1 > 70;
      speed = still ? 0 : clamp((x1 - x0) / Math.max(t1 - t0, 8) * 1000 / (radius * .82), -16, 16);
      held = false; aim = null;
    } else if (event.type === 'pointerup' && event.timeStamp - start.at < 400) {
      touched(); flip(1);
    }
    start = null; touchedAt = performance.now(); wake();
  }
  spin.addEventListener('pointerup', release);
  spin.addEventListener('pointercancel', release); // مرورگر حرکت را اسکرول عمودی تشخیص داد
  spin.addEventListener('keydown', event => {
    const way = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
    if (way && live) { event.preventDefault(); touched(); flip(way); }
  });
  let wake = () => {};

  /* ---- صحنه ---- */
  const VERTEX = 'attribute vec2 a;varying vec2 v;void main(){v=a*.5+.5;gl_Position=vec4(a,0.,1.);}';
  // از هر عکس یک بار برجستگی ساخته می‌شود: دو درجه‌ی محو شدن، و شیب آن‌ها.
  const RELIEF = `
precision highp float;varying vec2 v;uniform sampler2D t;uniform float e;
float lum(vec2 p,float b){vec3 c=texture2D(t,p,b).rgb;return dot(c,vec3(.32,.5,.18));}
float h(vec2 p){return lum(p,1.5)*.55+lum(p,3.)*.45;}
void main(){vec2 p=vec2(v.x,1.-v.y);
 float x=h(p-vec2(e,0.))-h(p+vec2(e,0.)),y=h(p+vec2(0.,e))-h(p-vec2(0.,e));
 gl_FragColor=vec4(clamp(.5+vec2(x,y)*2.6,0.,1.),h(p),1.);}`;
  const SCENE = `
precision highp float;
uniform vec2 res,cen,anc,light;uniform float R,psc,pw,time,yaw,pit,lift,lum,busy,sweep,gain,mirror;uniform vec3 rimc;
uniform sampler2D plate,coin,relief;
float hash(vec2 p){return fract(sin(dot(p,vec2(12.9898,78.233)))*43758.5453);}
const float D=6.,H=.06;
vec3 toW(vec3 v){float c=cos(pit),s=sin(pit);v=vec3(v.x,c*v.y-s*v.z,s*v.y+c*v.z);c=cos(yaw);s=sin(yaw);return vec3(c*v.x+s*v.z,v.y,-s*v.x+c*v.z);}
vec3 toL(vec3 v){float c=cos(yaw),s=sin(yaw);v=vec3(c*v.x-s*v.z,v.y,s*v.x+c*v.z);c=cos(pit);s=sin(pit);return vec3(v.x,c*v.y+s*v.z,-s*v.y+c*v.z);}
vec3 shade(vec3 alb,vec3 N,vec3 P,float h,float glint){
 vec3 L=normalize(vec3(light,1.5)-P*.6),V=normalize(vec3(0.,0.,D)-P),Hh=normalize(L+V);
 float d=max(dot(N,L),0.),sp=max(dot(N,Hh),0.);
 vec3 tint=vec3(1.,.95,.88);
 vec3 c=alb*(.30+1.08*d);
 c+=tint*alb*pow(sp,14.)*.8+tint*pow(sp,60.)*(.12+.5*h);
 c+=tint*glint*(.10+1.3*h*h)*(.35+alb);
 return c;}
vec4 hit(vec2 p){
 vec3 O=vec3(0.,0.,D),C=vec3(0.,0.,lift),dir=normalize(vec3(p,0.)-O);
 vec3 o=toL(O-C),d=toL(dir);
 float side=o.z>0.?1.:-1.;
 float t=(side*H-o.z)/d.z;vec3 q=o+d*t;float r=length(q.xy);
 if(t>0.&&r<1.){
  vec2 uv=vec2(q.x*side,q.y);vec2 tc=vec2(.5+uv.x*.4955,.5-uv.y*.4955);
  vec3 a=texture2D(coin,tc).rgb,n=texture2D(relief,vec2(tc.x,1.-tc.y)).rgb;a*=a*gain;
  float edge=1.-smoothstep(.9,.985,r);
  vec3 nl=normalize(vec3((n.r-.5)*2.1*side*edge,(n.g-.5)*2.1*edge,side));
  float s=uv.x*.86+uv.y*.5-sweep;float g=exp(-s*s*26.);
  vec3 P=C+toW(q);
  vec3 c=shade(a,toW(nl),P,clamp((n.b-.38)*1.5,0.,1.),g);
  return vec4(c,1.-smoothstep(1.-.004,1.,r));}
 float A=dot(d.xy,d.xy),B=dot(o.xy,d.xy),Q=dot(o.xy,o.xy)-1.,disc=B*B-A*Q;
 if(A>1e-5&&disc>0.){t=(-B-sqrt(disc))/A;q=o+d*t;if(t>0.&&abs(q.z)<H){
  float an=atan(q.y,q.x),re=sin(an*170.);vec3 nl=normalize(vec3(q.xy,0.)+vec3(-q.y,q.x,0.)*re*.55);
  float rim=smoothstep(H*.72,H,abs(q.z));
  vec3 a=mix(rimc*.55*(.75+.25*re),rimc,rim);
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
 vec2 vv=f/res-.5;c*=1.-dot(vv,vv)*.75;c*=lum;
 c=c/(1.+c*.22)*1.16;c=sqrt(max(c,0.));
 c+=(hash(f+fract(time)*61.)-.5)*.016;
 gl_FragColor=vec4(c,1.);}`;

  const frame = () => new Promise(ok => requestAnimationFrame(ok));
  const image = async url => { const i = new Image(); i.src = url; await i.decode(); return i; }; // باز شدن عکس، بیرون از کار اصلی صفحه
  // همان اندازه‌ای که مرورگر برای عکس روی صفحه برداشته، برای پشت سکه هم.
  function sameSize(srcset, url) {
    const list = set => set.split(/,\s+/).map(row => row.trim().split(/\s+/)).map(([src, w]) => [src, parseInt(w, 10)]);
    const width = (list(faces[0].srcset).find(([src]) => new URL(src, location.href).href === url) || [0, 1024])[1];
    return list(srcset).sort((a, b) => Math.abs(a[1] - width) - Math.abs(b[1] - width))[0][0];
  }

  async function begin() {
    const options = { alpha: false, antialias: false, powerPreference: 'high-performance' };
    const gl2 = canvas.getContext('webgl2', options), gl = gl2 || canvas.getContext('webgl', options);
    if (!gl) throw new Error('no WebGL');
    const info = gl.getExtension('WEBGL_debug_renderer_info');
    const noGpu = /swiftshader|llvmpipe|software|basic render/i.test(info ? gl.getParameter(info.UNMASKED_RENDERER_WEBGL) : '');
    const names = ['res', 'cen', 'anc', 'light', 'R', 'psc', 'pw', 'time', 'yaw', 'pit', 'lift', 'lum', 'busy', 'sweep', 'gain', 'rimc', 'plate', 'coin', 'relief'];
    const aniso = gl.getExtension('EXT_texture_filter_anisotropic');
    let scene, U, plate, sides;

    // صفحه هیچ‌وقت منتظر کارت گرافیک نمی‌ماند: تا بارگذاری عکس‌ها و سایه‌زن‌ها در آن تمام نشده، فریم اول خواسته نمی‌شود.
    const fence = gl2 ? () => gl.fenceSync(gl.SYNC_GPU_COMMANDS_COMPLETE, 0) : null;
    async function settled() {
      if (!fence) return;
      const mark = fence(); gl.flush();
      for (let i = 0; i < 600 && !gl.isContextLost() && gl.getSyncParameter(mark, gl.SYNC_STATUS) !== gl.SIGNALED; i++) await frame();
      gl.deleteSync(mark);
    }
    // دستگاه بدون کارت گرافیک هر فریم را دیر می‌کشد؛ فریم کنار صفحه کشیده و وقتی آماده شد کپی می‌شود تا اسکرول و لمس آزاد بمانند.
    const aside = noGpu && gl2 ? { box: gl.createFramebuffer(), paper: null, w: 0, h: 0, mark: null } : null;
    function drawAside(w, h) {
      if (!aside.paper || aside.w !== w || aside.h !== h) {
        gl.deleteRenderbuffer(aside.paper);
        aside.paper = gl.createRenderbuffer(); aside.w = w; aside.h = h;
        gl.bindRenderbuffer(gl.RENDERBUFFER, aside.paper); gl.renderbufferStorage(gl.RENDERBUFFER, gl.RGBA8, w, h);
        gl.bindFramebuffer(gl.FRAMEBUFFER, aside.box); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.RENDERBUFFER, aside.paper);
      }
      gl.bindFramebuffer(gl.FRAMEBUFFER, aside.box); gl.viewport(0, 0, w, h);
    }
    /** درست: چیزی در انتظار نمانده است. */
    function showAside() {
      if (!aside || !aside.mark) return true;
      if (gl.getSyncParameter(aside.mark, gl.SYNC_STATUS) !== gl.SIGNALED) return false;
      gl.deleteSync(aside.mark); aside.mark = null;
      if (canvas.width !== aside.w || canvas.height !== aside.h) { canvas.width = aside.w; canvas.height = aside.h; }
      gl.bindFramebuffer(gl.READ_FRAMEBUFFER, aside.box); gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, null);
      gl.blitFramebuffer(0, 0, aside.w, aside.h, 0, 0, aside.w, aside.h, gl.COLOR_BUFFER_BIT, gl.NEAREST);
      return true;
    }

    function compile(fragment) {
      const program = gl.createProgram();
      for (const [type, source] of [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, fragment]]) {
        const s = gl.createShader(type); gl.shaderSource(s, source); gl.compileShader(s); gl.attachShader(program, s);
      }
      gl.bindAttribLocation(program, 0, 'a'); gl.linkProgram(program);
      return program;
    }
    async function ready(program) {
      const wait = gl.getExtension('KHR_parallel_shader_compile');
      for (let i = 0; wait && i < 600 && !gl.isContextLost() && !gl.getProgramParameter(program, wait.COMPLETION_STATUS_KHR); i++) await frame();
      if (!gl.getProgramParameter(program, gl.LINK_STATUS)) throw new Error('shader');
      return program;
    }
    function texture(source, size, smooth) {
      const tex = gl.createTexture();
      gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, tex);
      if (source) gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, source);
      else gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, size, size, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, smooth ? gl.LINEAR_MIPMAP_LINEAR : gl.LINEAR);
      if (smooth && source) gl.generateMipmap(gl.TEXTURE_2D);
      if (smooth && aniso) gl.texParameterf(gl.TEXTURE_2D, aniso.TEXTURE_MAX_ANISOTROPY_EXT, 8);
      return tex;
    }
    /** رنگ لبه و میانگین روشنی، تا لبه‌ی سکه هم‌رنگ خودش باشد و عکس روشن و تاریک هر دو درست دیده شوند. */
    function measure(img) {
      const n = 48, c = Object.assign(document.createElement('canvas'), { width: n, height: n }), g = c.getContext('2d', { willReadFrequently: true });
      g.drawImage(img, 0, 0, n, n);
      const d = g.getImageData(0, 0, n, n).data, rim = [0, 0, 0], all = [0, 0, 0]; let rn = 0, an = 0;
      for (let y = 0; y < n; y++) for (let x = 0; x < n; x++) {
        const r = Math.hypot(x - n / 2 + .5, y - n / 2 + .5) / (n / 2), k = (y * n + x) * 4;
        if (r > .93 || d[k + 3] < 200) continue;
        const px = [0, 1, 2].map(j => (d[k + j] / 255) ** 2);
        all.forEach((_, j) => { all[j] += px[j]; }); an++;
        if (r > .8) { rim.forEach((_, j) => { rim[j] += px[j]; }); rn++; }
      }
      const mean = (all[0] * .3 + all[1] * .5 + all[2] * .2) / Math.max(an, 1);
      const gain = clamp(.225 / Math.max(mean, .05), .62, 1.35);
      return { gain, rim: rim.map(v => v / Math.max(rn, 1) * gain * 1.1) };
    }
    /** عکس با گوشه‌های شفاف روی رنگ خودش می‌نشیند تا لبه سیاه نشود. */
    function flat(img, size, rim) {
      const c = Object.assign(document.createElement('canvas'), { width: size, height: size }), g = c.getContext('2d');
      g.fillStyle = `rgb(${rim.map(v => Math.round(Math.sqrt(Math.min(v, 1)) * 255)).join()})`;
      g.fillRect(0, 0, size, size); g.drawImage(img, 0, 0, size, size);
      return c;
    }
    async function prepare() {
      const main = compile(SCENE), helper = compile(RELIEF);
      const cloth = full(hero.querySelector('[data-coin-cloth]')).then(image);
      const front = await full(photo), pictures = Promise.all([image(front), image(sameSize(faces[1].srcset, front))]);
      pictures.catch(() => {}); cloth.catch(() => {});
      scene = await ready(main); await ready(helper);
      gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
      gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
      gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
      const cl = await cloth;
      plate = { tex: texture(cl, 0, false), wide: cl.naturalWidth > cl.naturalHeight * 1.5 };
      sides = [];
      for (const img of await pictures) {
        await frame(); // کارهای هر رو در چند فریم پخش می‌شود تا صفحه همان لحظه هم روان بماند
        const tone = measure(img), size = img.naturalWidth > 900 ? 1024 : 512 * (img.naturalWidth > 400 ? 2 : 1);
        await frame();
        const tex = texture(flat(img, size, tone.rim.map(v => v / tone.gain)), 0, true);
        await frame();
        const relief = texture(null, 512, true), target = gl.createFramebuffer();
        gl.bindFramebuffer(gl.FRAMEBUFFER, target); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, relief, 0);
        gl.viewport(0, 0, 512, 512); gl.useProgram(helper); gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.uniform1i(gl.getUniformLocation(helper, 't'), 0); gl.uniform1f(gl.getUniformLocation(helper, 'e'), 1.6 / 512);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.deleteFramebuffer(target);
        gl.bindTexture(gl.TEXTURE_2D, relief); gl.generateMipmap(gl.TEXTURE_2D);
        sides.push({ tex, relief, ...tone });
      }
      gl.deleteProgram(helper);
      gl.useProgram(scene); U = {};
      names.forEach(n => { U[n] = gl.getUniformLocation(scene, n); });
      gl.uniform1i(U.plate, 0); gl.uniform1i(U.coin, 1); gl.uniform1i(U.relief, 2);
      await settled();
    }
    await prepare();

    let level = noGpu ? 2 : 0, frames = 0, slow = 0, seen = true, raf = 0, last = performance.now(), T = 0, idle = 0;
    let mx = 0, my = 0, tx = 0, ty = 0, dirty = true;
    const born = performance.now() - (noGpu ? 1200 : 0); // بدون کارت گرافیک، روشن شدن تدریجی پانزده فریم سنگین است؛ سکه یک‌باره روشن می‌آید.
    // دستگاهی که عقب می‌ماند، پیکسل کمتر می‌گیرد، نه حرکت بریده.
    function pace(gap) {
      if (gap > 1000 || noGpu) return;
      frames++; if (gap > 34) slow++;
      if (frames < 40) return;
      if (slow > 24 && level < 2) level++;
      frames = slow = 0;
    }
    function draw(now) {
      if (!showAside()) return;
      const cw = canvas.clientWidth, ch = canvas.clientHeight;
      if (!cw || !ch) return;
      const density = Math.min(devicePixelRatio || 1, 2, Math.sqrt(3.4e6 / (cw * ch)));
      const dpr = Math.max(density * [1, .8, .64][level], Math.min(density, 1));
      const w = Math.round(cw * dpr), h = Math.round(ch * dpr);
      if (!aside && (canvas.width !== w || canvas.height !== h)) { canvas.width = w; canvas.height = h; gl.viewport(0, 0, w, h); }
      const gap = now - last, dt = Math.min(gap / 1000, .05); last = now; T += dt;
      for (let i = 0; i < 4; i++) physics(dt / 4);
      const moving = held || Math.abs(speed) > .02 || (aim !== null && Math.abs(yaw - aim) > .002);
      if (moving) pace(gap);
      idle += ((moving ? 0 : 1) - idle) * Math.min(dt * 1.6, 1);
      mx += (tx - mx) * Math.min(dt * 3.2, 1); my += (ty - my) * Math.min(dt * 3.2, 1);
      const angle = yaw + idle * (Math.sin(T * .55) * .16 + mx * .22);
      pitch += (clamp(speed * .018, -.16, .16) + Math.sin(T * .41 + 1) * .06 * idle + my * .16 - pitch) * Math.min(dt * 3, 1);
      const lift = .22 + Math.min(Math.abs(speed) * .045, .5);
      const back = Math.cos(angle) * Math.cos(pitch) < 0 ? 1 : 0, face = sides[back];
      showSide(back);
      const box = photo.getBoundingClientRect(), base = canvas.getBoundingClientRect();
      radius = box.width / 2;
      const cx = (box.left - base.left + radius) * dpr, cy = (box.top - base.top + radius) * dpr, R = radius * dpr * .945;
      const pw = plate.wide ? 1800 : 800, ax = plate.wide ? 556 : 285, ay = plate.wide ? 382 : 330;
      const psc = Math.max(cx / ax, cy / ay, (w - cx) / (pw - ax), (h - cy) / (773 - ay)) * 1.03;
      [plate.tex, face.tex, face.relief].forEach((tex, i) => { gl.activeTexture(gl.TEXTURE0 + i); gl.bindTexture(gl.TEXTURE_2D, tex); });
      gl.uniform2f(U.res, w, h); gl.uniform2f(U.cen, cx, cy); gl.uniform2f(U.anc, ax, ay);
      gl.uniform2f(U.light, -.55 + Math.sin(T * .37) * .75 + mx * 1.1, .8 + Math.cos(T * .29) * .3 - my * .8);
      gl.uniform1f(U.R, R); gl.uniform1f(U.psc, psc); gl.uniform1f(U.pw, pw); gl.uniform1f(U.time, T);
      gl.uniform1f(U.yaw, angle); gl.uniform1f(U.pit, pitch); gl.uniform1f(U.lift, lift);
      gl.uniform1f(U.lum, .35 + .65 * Math.min((now - born) / 1100, 1));
      gl.uniform1f(U.busy, moving ? 1 : 0); gl.uniform1f(U.sweep, -1.7 + ((T % 7.5) / 7.5) * 7);
      gl.uniform1f(U.gain, face.gain); gl.uniform3fv(U.rimc, face.rim);
      if (aside) drawAside(w, h);
      gl.drawArrays(gl.TRIANGLES, 0, 3);
      if (aside) { aside.mark = fence(); gl.flush(); }
      dirty = moving || now - born < 1200;
    }
    const running = () => seen && !document.hidden && !calm.matches && !gl.isContextLost();
    // سکه‌ی در حال چرخش با همه‌ی فریم‌ها؛ سکه‌ی آرام ۳۰ فریم در ثانیه، و بعد از ۲۰ ثانیه بی‌کاری می‌ایستد تا باتری گوشی خالی نشود.
    function loop(now) {
      raf = 0;
      if (!running()) return;
      const resting = !dirty && !held && aim !== null && Math.abs(yaw - aim) < .002;
      if (resting && aside && aside.mark) showAside();
      else if (!resting || now - last > 31) draw(now);
      if (resting && !(aside && aside.mark) && (noGpu || now - Math.max(touchedAt, born, movedAt) > 20000)) return;
      raf = requestAnimationFrame(loop);
    }
    wake = () => { if (!raf && running()) { last = performance.now(); raf = requestAnimationFrame(loop); } };
    let movedAt = -1e9;
    if (matchMedia('(hover: hover)').matches) hero.addEventListener('pointermove', event => {
      if (event.pointerType !== 'mouse') return;
      const r = hero.getBoundingClientRect();
      tx = ((event.clientX - r.left) / r.width - .5) * 2; ty = ((event.clientY - r.top) / r.height - .5) * 2; movedAt = performance.now(); wake();
    }, { passive: true });
    new IntersectionObserver(list => { seen = list[list.length - 1].isIntersecting; wake(); }).observe(hero);
    new ResizeObserver(() => { dirty = true; wake(); }).observe(canvas);
    document.addEventListener('visibilitychange', wake);
    canvas.addEventListener('webglcontextlost', event => event.preventDefault());
    canvas.addEventListener('webglcontextrestored', () => { if (aside) { aside.box = gl.createFramebuffer(); aside.paper = aside.mark = null; aside.w = 0; } prepare().then(wake, () => {}); });
    calm.addEventListener('change', () => { hero.classList.toggle('is-live', !calm.matches); live = !calm.matches; wake(); });
    live = true;
    if (noGpu) { yaw = aim = 0; pitch = 0; }
    draw(performance.now());
    for (let i = 0; i < 600 && !gl.isContextLost() && !showAside(); i++) await frame();
    hero.classList.add('is-live');
    wake();
  }
  // با «کاهش حرکت» صحنه دانلود نمی‌شود. اگر بعداً خاموشش کنند، همان وقت شروع می‌شود.
  const go = () => begin().catch(() => {});
  // عکس سکه از همان اول هست و پشت و رو می‌شود؛ صحنه‌ی سه‌بعدی بعد از کارهای مهم‌تر صفحه می‌آید.
  let begun = false;
  const soon = () => {
    if (begun) return;
    begun = true;
    sharpen();
    window.requestIdleCallback ? requestIdleCallback(go, { timeout: 1000 }) : setTimeout(go, 100);
  };
  if (calm.matches) addEventListener('load', sharpen, { once: true });
  if (!calm.matches) { document.readyState === 'complete' ? soon() : addEventListener('load', soon, { once: true }); setTimeout(soon, 2500); }
  else calm.addEventListener('change', () => { if (!live && !calm.matches) go(); }, { once: true });
})();
