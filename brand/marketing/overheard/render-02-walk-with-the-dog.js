const { chromium } = require('playwright');
const fs = require('fs');
const F = __dirname + '/../../fonts/';
const ff = (n) => 'data:font/woff2;base64,' + fs.readFileSync(F + n).toString('base64');
const logo = fs.readFileSync(__dirname + '/../../logo/petprep-logo-horizontal-inverse.svg', 'utf8');
const css = (W, H, s) => `
@font-face{font-family:B;font-weight:800;src:url(${ff('BricolageGrotesque-800.woff2')})}
@font-face{font-family:I;font-weight:400;src:url(${ff('InstrumentSans-400.woff2')})}
@font-face{font-family:I;font-weight:700;src:url(${ff('InstrumentSans-700.woff2')})}
*{box-sizing:border-box}
html,body{margin:0;width:${W}px;height:${H}px;overflow:hidden}
body{background:radial-gradient(${900*s}px ${700*s}px at 18% 10%, #22342d 0%, #121614 68%);color:#F3F5F2;font-family:I;position:relative}
.wrap{position:absolute;left:72px;right:72px;top:${s<1?80:170}px}
.pill{display:inline-flex;align-items:center;gap:16px;border:2px solid #2f5a47;border-radius:999px;padding:${18*s}px 32px;font-family:I;font-weight:700;font-size:${30*s}px;letter-spacing:2.5px;color:#7FE0B4}
.lead{font-size:${46*s}px;line-height:1.3;margin-top:${56*s}px;color:#F3F5F2}
.lead .q{color:#A3ADA6}
.bub{position:relative;margin-left:auto;margin-top:${50*s}px;width:fit-content;background:#7FE0B4;color:#121614;border-radius:${56*s}px ${56*s}px 12px ${56*s}px;padding:${44*s}px 50px ${50*s}px;font-family:B;font-weight:800;font-size:${96*s}px;line-height:1.02;letter-spacing:-2px}
.hl{background:#121614;color:#7FE0B4;border-radius:14px;padding:0 14px;display:inline-block;margin-top:${10*s}px}
.emo{font-family:'Noto Color Emoji';font-size:${88*s}px;vertical-align:middle;margin-left:10px}
.heart{position:absolute;right:40px;bottom:-34px;width:${72*s}px;height:${72*s}px;border-radius:50%;background:#1C221F;display:flex;align-items:center;justify-content:center;font-family:'Noto Color Emoji';font-size:${38*s}px;border:4px solid #121614}
.tr{text-align:right;margin-top:${60*s}px;font-size:${36*s}px;color:#A3ADA6;line-height:1.35}
.tr b{color:#F3F5F2}
.h{font-family:B;font-weight:800;font-size:${128*s}px;line-height:.92;letter-spacing:-4px;margin-top:${90*s}px}
.h .g{color:#7FE0B4}
.sub{font-size:${40*s}px;line-height:1.35;color:#A3ADA6;margin-top:${36*s}px}
.sub b{color:#F3F5F2;font-weight:700}
.foot{position:absolute;left:62px;right:72px;bottom:${s<1?70:150}px;display:flex;align-items:center;justify-content:space-between}
.foot .l{width:${360*s}px}.foot .l svg{width:100%;height:auto;display:block}
.foot .hd{font-weight:700;font-size:${38*s}px;color:#7FE0B4}
.note{position:absolute;left:72px;bottom:${s<1?30:90}px;font-size:${24*s}px;color:#5A635D}
`;
const body = (s) => `
<div class=wrap>
 <div class=pill><span style="font-family:'Noto Color Emoji';letter-spacing:0">👀</span>OVERHEARD AT THE FOUNDER'S HOUSE · PART 2</div>
 <div class=lead>Saturday, 8 am. My kid is putting on shoes by the front door. <span class=q>Me: "Where are you going?"</span></div>
 <div class=bub>"Na sprehod.<br><span class=hl>S psom."</span><span class=emo>🐕</span><div class=heart>❤️</div></div>
 <div class=tr>"For a walk. <b>With the dog.</b>"</div>
 <div class=h>We don't<br>have a dog.<br><span class=g>We have PetPrep.</span></div>
 <div class=sub>The dog lives on the phone. <b>The steps are real.</b></div>
</div>
<div class=foot><div class=l>${logo}</div><div class=hd>@petprep.si</div></div>
<div class=note>Real conversation. Real kid. #walkyourpet</div>`;
(async () => {
  const b = await chromium.launch();
  for (const [name, W, H, s] of [['story', 1080, 1920, 1], ['linkedin', 1080, 1350, 0.82]]) {
    const p = await b.newPage({ viewport: { width: W, height: H }, deviceScaleFactor: 1 });
    await p.setContent(`<style>${css(W, H, s)}</style>${body(s)}`);
    await p.evaluate(() => document.fonts.ready);
    await p.waitForTimeout(300);
    await p.screenshot({ path: __dirname + `/02-walk-with-the-dog-${name === 'story' ? 'story' : 'linkedin'}.png` });
  }
  await b.close();
})();
