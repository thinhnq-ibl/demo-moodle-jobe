import json
import shlex
import sys
from pathlib import Path
from PIL import Image, ImageDraw

ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'verification_evidence'
QA=OUT/'defense-v1'
MANIFEST=json.loads((OUT/'demo_testcase_exchange_v1_manifest.json').read_text(encoding='utf-8'))

def main():
    shots=[]
    for scene in MANIFEST['scenes']:
        start,end=scene['output_start'],scene['output_end']
        for label,time in [('start',start+0.8),('middle',(start+end)/2),('end',end-1.0)]:
            shots.append((f's{scene["id"]:02}-{label}',max(0,time)))
    for i,t in enumerate([6,14,22,30,38,45]):
        shots.append((f'teacher-detail-{i}',MANIFEST['scenes'][1]['output_start']+t))
    if len(sys.argv)>1 and sys.argv[1]=='compose':
        for name,selection,columns in [('contact-middle',[s for s in shots if '-middle' in s[0]],3),
                                       ('contact-teacher',[s for s in shots if s[0].startswith('teacher-detail')],3),
                                       ('contact-boundaries',[s for s in shots if '-start' in s[0] or '-end' in s[0]],4)]:
            w,h=480,292
            canvas=Image.new('RGB',(columns*w,((len(selection)+columns-1)//columns)*h),'#e8edf0')
            draw=ImageDraw.Draw(canvas)
            for i,(label,t) in enumerate(selection):
                with Image.open(QA/(label+'.png')) as im:
                    canvas.paste(im.resize((480,270)),((i%columns)*w,(i//columns)*h))
                draw.text(((i%columns)*w+8,(i//columns)*h+272),f'{label}  {t:.1f}s',fill='#334155')
            canvas.save(QA/(name+'.jpg'),quality=92)
        print('Composed 3 review contact sheets.')
        return
    lines=['#!/bin/sh','set -eu']
    for label,t in shots:
        args=['ffmpeg','-hide_banner','-loglevel','error','-y','-ss',str(t),'-i',
              '/work/'+Path(MANIFEST['video']).resolve().relative_to(ROOT).as_posix(),
              '-frames:v','1','/work/verification_evidence/defense-v1/'+label+'.png']
        lines.append(' '.join(map(shlex.quote,args)))
    (ROOT/'e2e/recordings/defense-v1/qa.sh').write_text('\n'.join(lines)+'\n',encoding='utf-8',newline='\n')
    print(f'Prepared {len(shots)} output-video inspection frames.')

if __name__=='__main__':main()
