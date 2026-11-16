// Real Moodle recording: additive fixture, actual POSTs, saved-result assertions.
const {chromium, expect} = require('@playwright/test');
const fs = require('fs'); const path = require('path');
const DIR=path.resolve(__dirname,'recordings/defense-v1');
const EVIDENCE=path.resolve(__dirname,'../verification_evidence/defense-v1');
fs.mkdirSync(EVIDENCE,{recursive:true});
const F=JSON.parse(fs.readFileSync(path.join(DIR,'fixture.json'),'utf8'));
const plan=JSON.parse(fs.readFileSync(path.resolve(__dirname,'../docs/demo-plugin-v1/timeline.json'),'utf8'));
const records=[]; const state={};
const fromScene=Number(process.env.DEMO_FROM_SCENE||1);
const onlyScene=Number(process.env.DEMO_ONLY_SCENE||0);
if(fromScene>1||onlyScene){const previous=JSON.parse(fs.readFileSync(path.join(DIR,'segments.json'),'utf8'));Object.assign(F,previous.fixture);Object.assign(state,previous.state);records.push(...previous.scenes.filter(s=>onlyScene?s.id!==onlyScene:s.id<fromScene));}
const workspace=()=>`/local/testcase_exchange/index.php?course=${F.courseId}&question=${F.questionValue}`;
const sleep=(p,n)=>p.waitForTimeout(n*1000);
const style=`body{font-size:17px} .local-testcase-exchange-root{font-size:18px} .local-testcase-exchange-root .small,.local-testcase-exchange-root small{font-size:16px!important}.local-testcase-exchange-root pre,.local-testcase-exchange-root textarea{font-size:17px!important;line-height:1.45}.local-testcase-exchange-root .table td{padding:12px!important} .local-testcase-exchange-root .badge-warning{background:#e9e2d3;color:#514b3d}.local-testcase-exchange-root .badge-success{background:#e0e9e3;color:#354e40}.local-testcase-exchange-root .badge-danger{background:#eadfdf;color:#674848}.local-testcase-exchange-root .badge-info{background:#e0e7ee;color:#3d5061}html{scroll-behavior:auto!important}`;
async function ready(p){await p.waitForLoadState('domcontentloaded');await p.locator('body').waitFor();await sleep(p,.25);const tour=p.getByRole('button',{name:/Got it|Đã hiểu|Skip tour/}).first();if(await tour.isVisible().catch(()=>false))await tour.click();await p.addStyleTag({content:style});}
async function scroll(p,y){await p.evaluate(async target=>{const max=Math.max(0,document.documentElement.scrollHeight-innerHeight);target=Math.max(0,Math.min(max,target));const from=scrollY,dist=target-from;const duration=Math.abs(dist)/280*1000;await new Promise(resolve=>{const start=performance.now();function frame(t){const k=duration?Math.min(1,(t-start)/duration):1;window.scrollTo(0,from+dist*k);if(k<1)requestAnimationFrame(frame);else resolve();}requestAnimationFrame(frame);});},y);await sleep(p,.35);}
async function aim(p,loc){await loc.waitFor({state:'visible'});const y=await loc.evaluate(el=>el.getBoundingClientRect().top+scrollY-125);await scroll(p,y);}
async function emphasize(p,loc,seconds=1){await aim(p,loc);await loc.evaluate(el=>{el.dataset.prevOutline=el.style.outline;el.style.outline='2px solid #879aa8';el.style.outlineOffset='5px'});await sleep(p,seconds);await loc.evaluate(el=>{el.style.outline=el.dataset.prevOutline||'';el.style.outlineOffset=''});}
async function navigate(p,loc){await emphasize(p,loc,.7);await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),loc.click({force:true})]);await ready(p);}
async function tab(p,id){const a=p.locator(`a[href="${id}"]`).first();await aim(p,a);await a.click();await p.locator(id).waitFor({state:'visible'});await sleep(p,.5);}
async function courseQuiz(p){await navigate(p,p.locator('a[href*="/my/courses.php"]').first());let course=p.locator(`a[href*="/course/view.php?id=${F.courseId}"]:visible`).first();if(!await course.count()){const search=p.locator('input[type="search"],input[name="search"],input[data-region="input"]').first();if(await search.count()){await search.fill('Thực hành thiết kế testcase');await search.press('Enter');await sleep(p,1);}}course=p.locator(`a[href*="/course/view.php?id=${F.courseId}"]:visible`).first();await navigate(p,course);expect(new URL(p.url()).searchParams.get('id')).toBe(String(F.courseId));await navigate(p,p.locator(`a[href*="/mod/quiz/view.php?id=${F.quizCmId}"]:visible`).first());}
async function pluginFromQuiz(p){let entry=p.locator('a[href*="/local/testcase_exchange/index.php"]:visible').first();if(!await entry.count()){await navigate(p,p.locator(`a[href*="/mod/quiz/view.php?id=${F.quizCmId}"]:visible`).first());entry=p.locator('a[href*="/local/testcase_exchange/index.php"]:visible').first();}await navigate(p,entry);const select=p.locator('#teacherQuestionSelect,#question').first();if(await select.count()){const values=await select.locator('option').evaluateAll(es=>es.map(e=>e.value));if(values.includes(F.questionValue)&&await select.inputValue()!==F.questionValue){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),select.selectOption(F.questionValue)]);await ready(p);}}}
async function record(browser,id,role,url,prepare,task){
 if(onlyScene?id!==onlyScene:id<fromScene)return;
 const scene=plan.scenes.find(s=>s.id===id);const sceneDir=path.join(DIR,`scene-${String(id).padStart(2,'0')}`);fs.mkdirSync(sceneDir,{recursive:true});
 const context=await browser.newContext({baseURL:'http://localhost:8080',storageState:path.join(DIR,(role==='intro'?'teacher':role)+'.json'),viewport:{width:1920,height:920},recordVideo:{dir:sceneDir,size:{width:1920,height:920}}});
 const pageCreated=Date.now();const p=await context.newPage();p.setDefaultTimeout(20000);p.setDefaultNavigationTimeout(45000);
 try{await p.goto(url);await ready(p);if(prepare)await prepare(p);await sleep(p,.4);const start=(Date.now()-pageCreated)/1000;const wall=Date.now();console.log(`SCENE ${id} START ${role}: ${scene.title}`);await task(p);const elapsed=(Date.now()-wall)/1000;const planned=scene.end-scene.start;if(elapsed<planned)await sleep(p,planned-elapsed);const duration=(Date.now()-wall)/1000;await p.screenshot({path:path.join(EVIDENCE,`scene-${id}-end.png`)});await context.storageState({path:path.join(DIR,(role==='intro'?'teacher':role)+'.json')});const v=p.video();await p.close();await context.close();records.push({id,role,title:scene.title,caption:scene.caption,start,duration,video:await v.path()});fs.writeFileSync(path.join(DIR,'segments.json'),JSON.stringify({fixture:F,state,scenes:records},null,2));console.log(`SCENE ${id} DONE ${duration.toFixed(1)}s`);
 }catch(e){await p.screenshot({path:path.join(EVIDENCE,`FAILED-${id}.png`)}).catch(()=>{});fs.writeFileSync(path.join(EVIDENCE,`FAILED-${id}.txt`),`${e.stack}\n${p.url()}\n${await p.locator('body').innerText()}`);await context.close();throw e;}
}
async function latest(p){return p.locator('.tce-history-desktop-table tbody tr[id^="run-"]').first();}
async function run(p){await navigate(p,p.locator('#btnSubmitRunTest'));const row=await latest(p);await expect(row).toBeVisible();return row;}
async function footer(p){await scroll(p,await p.evaluate(()=>document.documentElement.scrollHeight-innerHeight));await sleep(p,3);}

(async()=>{const b=await chromium.launch({channel:'chrome',headless:true});try{
await record(b,1,'teacher','/my/',null,async p=>{await expect(p).toHaveURL(/\/my\//);await scroll(p,0);await sleep(p,4)});
await record(b,2,'teacher','/my/',null,async p=>{
 await courseQuiz(p);
 await navigate(p,p.locator('a[href*="/mod/quiz/edit.php?cmid="]:visible').first());
 await navigate(p,p.locator('a[title^="Edit question"]').first());
 // Collapse irrelevant configuration using Moodle's own controls, then show the task.
 const collapse=p.getByText('Collapse all',{exact:true}).first();
 if(await collapse.isVisible().catch(()=>false))await collapse.click();
 else {const expand=p.getByText('Expand all',{exact:true}).first();if(await expand.isVisible().catch(()=>false)){await expand.click();await sleep(p,.3);await p.getByText('Collapse all',{exact:true}).first().click();}}
 const general=p.locator('fieldset').filter({has:p.locator('input#id_name')}).first();
 const toggle=general.locator('legend a,legend button').first();if(await toggle.count())await toggle.click();
 await aim(p,p.locator('#id_name'));await sleep(p,5);
 const save=p.locator('#id_submitbutton');await navigate(p,save);
 const link=p.locator('a[title^="Edit question"]').first();const href=await link.getAttribute('href');F.questionId=Number(new URL(href,'http://localhost:8080').searchParams.get('id'));F.questionValue=`${F.quizId}:${F.questionId}`;
 await navigate(p,p.locator(`a[href="http://localhost:8080/mod/quiz/view.php?id=${F.quizCmId}"]`).first());
 await pluginFromQuiz(p);state.teacherHub=p.url();await scroll(p,0);await sleep(p,3);await tab(p,'#tab_policy');await emphasize(p,p.locator('select[name="review_mode"]'),4);await footer(p);
});
await record(b,3,'student','/my/',null,async p=>{
 await courseQuiz(p);const attempt=p.getByRole('button',{name:/Attempt quiz|Continue your attempt|Start attempt|Re-attempt quiz|Tiếp tục|Bắt đầu/i}).first();await navigate(p,attempt);
 const confirm=p.locator('.modal.show').getByRole('button',{name:/Start attempt|Bắt đầu/}).first();if(await confirm.isVisible().catch(()=>false))await navigate(p,confirm);
 await sleep(p,1);const editor=p.locator('.que .ace_editor').first();await editor.click();await p.keyboard.press('Control+End');await p.keyboard.press('Enter');await p.keyboard.type('# Bai lam cua sinh vien',{delay:25});
 const check=p.locator('.que button[type="submit"]').filter({hasText:/Check|Kiểm tra/}).first();await navigate(p,check);await expect(p.locator('.que').first()).toContainText('Passed all tests!');await expect(p.locator('.que .state').first()).toHaveText('Correct');await p.screenshot({path:path.join(EVIDENCE,'coderunner-valid.png')});await sleep(p,3);
 await pluginFromQuiz(p);state.studentHub=p.url();await scroll(p,0);await sleep(p,3);
});
await record(b,4,'student',workspace(),null,async p=>{
 await scroll(p,0);await sleep(p,3);await emphasize(p,p.locator('#test_input'),1);await p.locator('#test_input').fill(plan.scenario.input);await p.locator('#predicted_output').fill('True');await sleep(p,4);
 await aim(p,p.locator('#purpose'));await p.locator('#purpose').fill(plan.scenario.initial_purpose);await p.locator('#category').selectOption('boundary');await sleep(p,4);
 const row=await run(p);state.r1=await row.getAttribute('id');await expect(row).toContainText('Không khớp');
});
await record(b,5,'student',workspace(),async p=>{await aim(p,await latest(p))},async p=>{
 await emphasize(p,p.locator('#'+state.r1),6);await p.reload();await ready(p);const row=p.locator('#'+state.r1);await aim(p,row);await expect(row).toContainText('True');await expect(row).toContainText('Không khớp');await row.locator('summary').click();await sleep(p,6);await footer(p);
});
await record(b,6,'student',workspace(),async p=>{await aim(p,p.locator('#runTestForm'))},async p=>{
 await p.locator('#predicted_output').fill('False');await p.locator('#purpose').fill(plan.scenario.corrected_purpose);await emphasize(p,p.locator('#purpose'),3);const row=await run(p);state.r2=await row.getAttribute('id');expect(state.r2).not.toBe(state.r1);await expect(row).toContainText('Khớp');await sleep(p,6);
 await tab(p,'#seed_search');await p.locator('#tceDuplicateSearchInput').fill(plan.scenario.input);await p.locator('#btnCheckDuplicate').click();await emphasize(p,p.locator('#tceDuplicateResultContainer'),3);
 await tab(p,'#student_solve');const button=p.locator('#'+state.r2).getByRole('button',{name:'Gửi đóng góp'});await navigate(p,button);await tab(p,'#contributions');const cr=p.locator('tr[id^="contrib_"]').first();state.contribution=Number((await cr.getAttribute('id')).replace('contrib_',''));await expect(cr).toContainText(/Chờ duyệt|Pending/);await sleep(p,3);
});
await record(b,7,'teacher',workspace(),p=>tab(p,'#tab_review'),async p=>{
 const button=p.locator(`button[data-target="#reviewModal_${state.contribution}"]`);await emphasize(p,button,.7);await button.click();const modal=p.locator(`#reviewModal_${state.contribution}`);await expect(modal).toBeVisible();await expect(modal.locator('.tce-saved-purpose')).toContainText(plan.scenario.corrected_purpose);await modal.locator('[name="decision"]').selectOption('needs_explanation');await modal.locator('[name="review_note"]').fill(plan.scenario.review_request);await sleep(p,7);await navigate(p,modal.locator('button[type="submit"]'));await sleep(p,3);
});
await record(b,8,'student',workspace(),p=>tab(p,'#contributions'),async p=>{
 const row=p.locator(`#contrib_${state.contribution}`);await aim(p,row);await expect(row).toContainText(plan.scenario.review_request);await sleep(p,3);await row.locator('[name="explanation"]').fill(plan.scenario.student_explanation);await sleep(p,7);await navigate(p,row.locator('form:has(input[value="explain"]) button[type="submit"]'));await tab(p,'#contributions');await sleep(p,2);
});
await record(b,9,'teacher',workspace(),p=>tab(p,'#tab_review'),async p=>{
 await p.locator(`button[data-target="#reviewModal_${state.contribution}"]`).click();const modal=p.locator(`#reviewModal_${state.contribution}`);await expect(modal.locator('.tce-saved-purpose')).toContainText(plan.scenario.student_explanation);await sleep(p,4);await modal.locator('[name="decision"]').selectOption('approved');await modal.locator('[name="rating"]').selectOption('4');await modal.locator('[name="review_note"]').fill(plan.scenario.final_feedback);await sleep(p,8);await navigate(p,modal.locator('button[type="submit"]'));await sleep(p,2);
});
await record(b,10,'teacher',workspace(),p=>tab(p,'#tab_bank'),async p=>{
 const row=p.locator('#tab_bank tr').filter({hasText:plan.scenario.input}).first();await aim(p,row);await expect(row).toContainText('False');await expect(row).toContainText(/student1|Sinh viên Một/);await emphasize(p,row,6);await footer(p);await p.screenshot({path:path.join(EVIDENCE,'bank-full.png'),fullPage:true});
});
await record(b,11,'student',workspace(),async p=>{await aim(p,await latest(p))},async p=>{
 await p.reload();await ready(p);const rows=p.locator('.tce-history-desktop-table tr[id^="run-"]');await expect(rows).toHaveCount(2);await aim(p,rows.first());await sleep(p,6);
 for(const [id,purpose] of [[state.r1,plan.scenario.initial_purpose],[state.r2,plan.scenario.corrected_purpose]]){const r=p.locator('#'+id);await aim(p,r);await r.locator('summary').click();await expect(r.locator('details')).toContainText(purpose);await sleep(p,6);}
 await p.screenshot({path:path.join(EVIDENCE,'saved-runs-full.png'),fullPage:true});
});
await record(b,12,'student',workspace(),p=>tab(p,'#contributions'),async p=>{
 await p.reload();await ready(p);await tab(p,'#contributions');const row=p.locator(`#contrib_${state.contribution}`);await aim(p,row);await row.locator('summary').click();await expect(row).toContainText(plan.scenario.student_explanation);await expect(row).toContainText(plan.scenario.final_feedback);await expect(row).toContainText('4');await sleep(p,8);await p.screenshot({path:path.join(EVIDENCE,'final-feedback-full.png'),fullPage:true});
});
fs.writeFileSync(path.join(DIR,'fixture.json'),JSON.stringify(F,null,2));console.log('RECORDING_COMPLETE',JSON.stringify({fixture:F,state,totalSeconds:records.reduce((n,s)=>n+s.duration,0)}));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1});
