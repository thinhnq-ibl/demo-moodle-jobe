"""Prepare reproducible FFmpeg commands from actual recorded scene timings."""
import json
import hashlib
import shlex
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
WORK = ROOT / 'e2e/recordings/defense-v1'
OUT = ROOT / 'verification_evidence'

def linux(p):
    return '/work/' + Path(p).resolve().relative_to(ROOT).as_posix()

def ass_time(s):
    cs = round(s * 100)
    return f'{cs//360000}:{cs//6000%60:02}:{cs//100%60:02}.{cs%100:02}'

def srt_time(s):
    ms = round(s * 1000)
    return f'{ms//3600000:02}:{ms//60000%60:02}:{ms//1000%60:02},{ms%1000:03}'

def header():
    return '''[Script Info]
Title: Testcase Exchange - Defense demo V1
ScriptType: v4.00+
PlayResX: 1920
PlayResY: 1080
WrapStyle: 2
ScaledBorderAndShadow: yes

[V4+ Styles]
Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding
Style: Teacher,DejaVu Sans,28,&H00534133,&H00534133,&H00EBE4DC,&H00EBE4DC,-1,0,0,0,100,100,0,0,3,7,0,7,32,32,17,1
Style: Student,DejaVu Sans,28,&H004A513E,&H004A513E,&H00E3E7DF,&H00E3E7DF,-1,0,0,0,100,100,0,0,3,7,0,7,32,32,17,1
Style: Intro,DejaVu Sans,28,&H00534133,&H00534133,&H00EBE4DC,&H00EBE4DC,-1,0,0,0,100,100,0,0,3,7,0,7,32,32,17,1
Style: CaptionTitle,DejaVu Sans,28,&H00534133,&H00534133,&H00F7F6F4,&H00F7F6F4,0,0,0,0,100,100,0,0,1,0,0,5,60,60,0,1

[Events]
Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text
'''

def main():
    data = json.loads((WORK/'segments.json').read_text(encoding='utf-8'))
    data['scenes'].sort(key=lambda scene: scene['id'])
    previous_path = OUT/'demo_testcase_exchange_v1_manifest.json'
    previous = json.loads(previous_path.read_text(encoding='utf-8')) if previous_path.exists() else {'scenes': []}
    cached = {s['id']: s for s in previous['scenes']}
    render_signature = hashlib.sha256(('single-line-caption-v3\n'+header()).encode('utf-8')).hexdigest()
    subtitle_dir = OUT/'defense-v1/subtitles'
    subtitle_dir.mkdir(parents=True, exist_ok=True)
    commands = ['#!/bin/sh', 'set -eu']
    concat, cues, merged_events = [], [], []
    offset = 0.0
    for i, scene in enumerate(data['scenes']):
        role = scene['role']
        style, label = {'teacher': ('Teacher', 'Giáo Viên'), 'student': ('Student', 'Sinh Viên'),
                        'intro': ('Intro', 'Testcase Exchange')}[role]
        duration = scene['duration']
        assert len(scene['caption']) == 1
        assert Path(scene['video']).suffix == '.webm', 'Render only original, uncaptioned recordings'
        title = r'{\an5\pos(960,1030)}' + scene['caption'][0]
        events = [f'Dialogue: 10,0:00:00.00,{ass_time(duration)},{style},,0,0,0,,{label}',
                  f'Dialogue: 5,0:00:00.00,{ass_time(duration)},CaptionTitle,,0,0,0,,{title}']
        subtitle = WORK / f'scene-{scene["id"]:02}-overlay.ass'
        subtitle.write_text(header()+'\n'.join(events)+'\n',encoding='utf-8')
        clip = WORK / f'clip-{scene["id"]:02}.mp4'
        args = ['ffmpeg','-hide_banner','-loglevel','warning','-y','-ss',str(scene['start']),
                '-i',linux(scene['video']),'-t',str(duration),'-vf',
                f'pad=1920:1080:0:64:color=0xf4f6f7,subtitles={linux(subtitle)}',
                '-an','-c:v','libx264','-preset','fast','-crf','19','-pix_fmt','yuv420p',
                '-r','30','-movflags','+faststart',linux(clip)]
        fields = ('video', 'start', 'duration', 'role', 'caption')
        unchanged = previous.get('render_signature') == render_signature and clip.exists() and scene['id'] in cached and all(scene.get(k) == cached[scene['id']].get(k) for k in fields)
        if not unchanged:
            commands.append(' '.join(map(shlex.quote,args)))
        concat.append(f"file '{linux(clip)}'")
        cues.append(f'{i+1}\n{srt_time(offset)} --> {srt_time(offset+duration)}\n'+'\n'.join(scene['caption']))
        merged_events.extend([
            f'Dialogue: 10,{ass_time(offset)},{ass_time(offset+duration)},{style},,0,0,0,,{label}',
            f'Dialogue: 5,{ass_time(offset)},{ass_time(offset+duration)},CaptionTitle,,0,0,0,,{title}',
        ])
        scene['output_start'] = offset
        offset += duration
        scene['output_end'] = offset
    (WORK/'concat.txt').write_text('\n'.join(concat)+'\n',encoding='utf-8')
    delivery = OUT/'delivery'
    delivery.mkdir(exist_ok=True)
    final = delivery/'demo_testcase_exchange_v1_final_v3.mp4'
    args=['ffmpeg','-hide_banner','-loglevel','warning','-y','-f','concat','-safe','0',
          '-i',linux(WORK/'concat.txt'),'-f','lavfi','-i','anullsrc=channel_layout=stereo:sample_rate=48000',
          '-c:v','copy','-c:a','aac','-b:a','96k','-shortest','-movflags','+faststart',linux(final)]
    commands.append(' '.join(map(shlex.quote,args)))
    (WORK/'render.sh').write_text('\n'.join(commands)+'\n',encoding='utf-8',newline='\n')
    (subtitle_dir/'content.srt').write_text('\n\n'.join(cues)+'\n',encoding='utf-8')
    (subtitle_dir/'overlay.ass').write_text(header()+'\n'.join(merged_events)+'\n',encoding='utf-8')
    data['expected_duration_seconds']=offset
    data['video']=str(final)
    data['render_signature']=render_signature
    data['caption_policy']='One short caption per view, one fixed line; separate corner role label; no subtitle sidecars next to MP4.'
    data['audio']='Silent AAC track; captions burned into video, no spoken narration.'
    (OUT/'demo_testcase_exchange_v1_manifest.json').write_text(json.dumps(data,ensure_ascii=False,indent=2),encoding='utf-8')
    print(f'Prepared {len(data["scenes"])} scenes; duration {offset:.2f}s; output {final}')

if __name__=='__main__':
    main()
