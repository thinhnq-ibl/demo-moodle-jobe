const {chromium}=require('@playwright/test');
const fs=require('fs');const path=require('path');const {pathToFileURL}=require('url');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});const results=[];
 try{
  for(const name of process.argv.slice(2)){
   const file=path.resolve(name);const page=await browser.newPage({viewport:{width:1280,height:800}});
   await page.goto(pathToFileURL(file).href);
   await page.waitForSelector('video');
   await page.evaluate(async()=>{const v=document.querySelector('video');v.muted=true;await v.play()});
   await page.waitForTimeout(3500);
   let state=await page.evaluate(()=>{const v=document.querySelector('video');return {time:v.currentTime,duration:v.duration,readyState:v.readyState,error:v.error?.message||null,frames:v.getVideoPlaybackQuality().totalVideoFrames}});
   if(state.error||state.time<1||state.frames<20)throw Error('Playback did not advance: '+JSON.stringify(state));
   const checks=[state];
   for(const t of [.25,.65,.90].map(r=>Math.floor(state.duration*r))){
    await page.evaluate(async t=>{const v=document.querySelector('video');v.currentTime=t;await new Promise(r=>v.addEventListener('seeked',r,{once:true}));await v.play()},t);
    await page.waitForTimeout(1500);
    const point=await page.evaluate(()=>{const v=document.querySelector('video');return {time:v.currentTime,error:v.error?.message||null,frames:v.getVideoPlaybackQuality().totalVideoFrames}});
    if(point.error||point.time<t+.5)throw Error('Seek/play failed: '+JSON.stringify(point));checks.push(point);
   }
   const screenshot=path.resolve('verification_evidence/defense-v1',path.basename(file,'.mp4')+'-browser-playback.png');
   await page.screenshot({path:screenshot});results.push({file,checks,screenshot});await page.close();
  }
  fs.writeFileSync(path.resolve('verification_evidence/defense-v1/playback-verification.json'),JSON.stringify(results,null,2));console.log(JSON.stringify(results,null,2));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
