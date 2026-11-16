"""Build the 3:30 edit, speeding navigation while preserving evidence reading."""
import json
import shlex
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
WORK = ROOT/'e2e/recordings/defense-v1'
OUT = ROOT/'verification_evidence'
EDIT = WORK/'edit-3m30'
EDIT.mkdir(exist_ok=True)
SOURCE_FRAMES = [132,1479,606,601,513,799,510,511,508,450,780,319]
TARGET_FRAMES = [90,540,480,601,513,698,510,511,508,450,960,439]
assert sum(TARGET_FRAMES) == 210*30

def linux(p):
    return '/work/'+Path(p).resolve().relative_to(ROOT).as_posix()

def command(args):
    return ' '.join(map(shlex.quote, map(str,args)))

def retime_graph(parts):
    """Parts are source start/end frames and exact output frame counts."""
    graph = [f'[0:v]split={len(parts)}'+''.join(f'[s{i}]' for i in range(len(parts)))]
    for i,(start,end,count) in enumerate(parts):
        ratio=count/(end-start)
        graph.append(f'[s{i}]trim=start_frame={start}:end_frame={end},'
                     f'setpts=(PTS-STARTPTS)*{ratio:.12f},fps=30,'
                     f'tpad=stop_mode=clone:stop_duration=0.1,trim=end_frame={count},'
                     f'setpts=N/(30*TB)[p{i}]')
    graph.append(''.join(f'[p{i}]' for i in range(len(parts)))+
                 f'concat=n={len(parts)}:v=1:a=0[v]')
    return ';'.join(graph)

def main():
    manifest=json.loads((OUT/'demo_testcase_exchange_v1_manifest.json').read_text(encoding='utf-8'))
    manifest['scenes'].sort(key=lambda s:s['id'])
    shell=['#!/bin/sh','set -eu']
    concat=[]
    offset=0
    for scene,source_count,target_count in zip(manifest['scenes'],SOURCE_FRAMES,TARGET_FRAMES):
        number=scene['id']
        source=WORK/f'clip-{number:02}.mp4'
        # Refuse stale or unexpected input clips.
        shell.append('test "$(ffprobe -v error -select_streams v:0 -show_entries stream=nb_frames -of csv=p=0 '+
                     shlex.quote(linux(source))+')" -eq '+str(source_count))
        output=source
        parts=None
        if number==2:
            # Dashboard/course/Quiz quickly; skip technical settings and teacher hub tour.
            # Preserve six seconds on the question, then show scrolling, Save, and return.
            parts=[(0,300,180),(540,720,180),(720,960,120),(960,1080,60)]
        elif number==3:
            # Faster entry, retain the last eight seconds including Check and plugin entry.
            parts=[(0,366,240),(366,606,240)]
        elif number==6:
            # Keep result and novelty reading; accelerate only tab/scroll transitions.
            parts=[(0,345,345),(345,405,24),(405,525,120),(525,690,100),(690,799,109)]
        if target_count!=source_count:
            output=EDIT/f'clip-{number:02}.mp4'
            args=['ffmpeg','-hide_banner','-loglevel','warning','-y','-i',linux(source)]
            if parts:
                assert sum(p[2] for p in parts)==target_count
                args+=['-filter_complex',retime_graph(parts),'-map','[v]']
            else:
                args+=['-vf',f'tpad=stop_mode=clone:stop_duration=7,trim=end_frame={target_count},setpts=N/(30*TB)']
            args+=['-an','-c:v','libx264','-preset','fast','-crf','17','-pix_fmt','yuv420p',
                   '-r','30','-frames:v',target_count,'-movflags','+faststart',linux(output)]
            shell.append(command(args))
        concat.append(f"file '{linux(output)}'")
        scene.update(output_start=offset/30,output_end=(offset+target_count)/30,
                     source_frames=source_count,output_frames=target_count,
                     duration=target_count/30,edit_parts=parts)
        offset+=target_count
    (EDIT/'concat.txt').write_text('\n'.join(concat)+'\n',encoding='utf-8')
    final=OUT/'delivery/Demo_Plugin_V1_3m30.mp4'
    # A single continuous encode removes changing per-clip H.264 parameters/timestamps.
    # Main profile, no B-frames, and a regular closed GOP favour older desktop players.
    shell.append(command(['ffmpeg','-hide_banner','-loglevel','warning','-y',
        '-f','concat','-safe','0','-i',linux(EDIT/'concat.txt'),
        '-f','lavfi','-i','anullsrc=channel_layout=stereo:sample_rate=48000',
        '-vf','setpts=PTS-STARTPTS,fps=30,tpad=stop_mode=clone:stop_duration=0.1,trim=end_frame=6300',
        '-c:v','libx264','-preset','fast','-crf','19','-profile:v','main','-level:v','4.0',
        '-pix_fmt','yuv420p','-bf','0','-g','60','-keyint_min','60','-sc_threshold','0',
        '-r','30','-fps_mode','cfr','-frames:v','6300',
        '-c:a','aac','-profile:a','aac_low','-b:a','96k','-ar','48000','-ac','2',
        '-af','atrim=duration=210,asetpts=PTS-STARTPTS','-t','210',
        '-movflags','+faststart',linux(final)]))
    (EDIT/'render.sh').write_text('\n'.join(shell)+'\n',encoding='utf-8',newline='\n')
    manifest.update(video=str(final),expected_duration_seconds=210,
                    pacing='Faster teacher/student navigation; no teacher configuration tour; saved evidence and feedback reading retained.',
                    encoding='Continuous H.264 Main level 4, yuv420p, no B-frames, 30 fps, AAC LC, fast-start')
    (OUT/'demo_plugin_v1_3m30_manifest.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    print('Prepared exact 6300-frame / 210-second edit; teacher configuration tour omitted.')

if __name__=='__main__':main()
