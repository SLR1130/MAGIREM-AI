# Coping Toolkit demonstration assets

The six scene sprite sheets and source videos were supplied by the requester. The requester confirmed that the supplied demonstrations they own or have permission to distribute are authorized for public use within MAGIREM. This authorization is the basis for deploying the six mapped scenes; it does not independently establish the original creator or upstream license. The supplied files contain no creator attribution, copyright notice, source URL, or license terms, and their metadata is blank.

The source sprite sheets are preserved without redrawing. The `previews` files are exact 256-by-256 crops of each atlas's first cell, used as compact card thumbnails. Original WebM files remain local; production uses only the H.264 derivatives, sprite atlases, and preview crops. Other media with unresolved distribution rights is not included.

`COPING_TOOLKIT_DEMONSTRATIONS_PUBLIC` remains opt-in and defaults to `false`. The authorized production release enables it explicitly. These requester-authorized files may be distributed in MAGIREM; do not treat that confirmation as permission to redistribute them elsewhere.

## Authorized production files

All paths below are relative to `public/assets/coping/demonstrations`. The requester has authorized public use of these six mapped scenes within MAGIREM, subject to the activity-specific limits documented here.

| Scene | Sprite atlas | Preview crop | Source WebM (not deployed) | H.264 derivative (deployed) |
| --- | --- | --- | --- | --- |
| Box breathing | `sprites/MAGIREM-box-breathing-spritesheet-60f.png` | `previews/MAGIREM-box-breathing-spritesheet-60f-frame-01.png` | `videos/MAGIREM-box-breathing-60fps-loop.webm` | `videos/MAGIREM-box-breathing-loop-h264.mp4` |
| Cognitive reframing | `sprites/MAGIREM-cognitive-reframing-spritesheet-60f.png` | `previews/MAGIREM-cognitive-reframing-spritesheet-60f-frame-01.png` | `videos/MAGIREM-cognitive-reframing-60fps-loop.webm` | `videos/MAGIREM-cognitive-reframing-loop-h264.mp4` |
| Grounding technique | `sprites/MAGIREM-grounding-technique-spritesheet-60f.png` | `previews/MAGIREM-grounding-technique-spritesheet-60f-frame-01.png` | `videos/MAGIREM-grounding-technique-60fps-loop.webm` | `videos/MAGIREM-grounding-technique-loop-h264.mp4` |
| Journaling | `sprites/MAGIREM-journaling-spritesheet-60f.png` | `previews/MAGIREM-journaling-spritesheet-60f-frame-01.png` | `videos/MAGIREM-journaling-60fps-loop.webm` | `videos/MAGIREM-journaling-loop-h264.mp4` |
| Physical activity | `sprites/MAGIREM-physical-activity-spritesheet-60f.png` | `previews/MAGIREM-physical-activity-spritesheet-60f-frame-01.png` | `videos/MAGIREM-physical-activity-60fps-loop.webm` | `videos/MAGIREM-physical-activity-loop-h264.mp4` |
| Progressive muscle relaxation | `sprites/MAGIREM-progressive-muscle-relaxation-spritesheet-60f.png` | `previews/MAGIREM-progressive-muscle-relaxation-spritesheet-60f-frame-01.png` | `videos/MAGIREM-progressive-muscle-relaxation-60fps-loop.webm` | `videos/MAGIREM-progressive-muscle-relaxation-loop-h264.mp4` |

The physical-activity source `MAGIREM-physical-activity-60fps-loop.webm` (192 frames) was used for the listed derivative; the separate `(1)` WebM (167 frames) was not used. Both supplied physical-activity sprite-sheet copies have matching SHA-256 hashes, and only one is stored above. Original source videos remain local and are not required by the production player.

## Activity mapping

| Supplied scene | Activities using it |
| --- | --- |
| Box breathing | Box Breathing |
| Progressive muscle relaxation | Progressive Muscle Relaxation |
| Cognitive reframing | Cognitive Reframing |
| Grounding technique | Grounding Technique and 5-4-3-2-1 Grounding |
| Journaling | Journaling and Expressive Journaling |
| Physical activity | Physical Activity and Take a Walk; walking is shown as one optional example |

The other seven built-in activities have no matching supplied demonstration and stay written-guidance only. No unrelated scene is substituted.

## Stage-specific sprite playback

The atlases are 8-by-8 grids with 256-pixel cells; the 60 populated frames are played at the inspected 15 fps source cadence. Stage changes select only their configured frame segment. A completed one-shot segment holds its configured final frame. The optional MP4 clips are not synchronized to stages and are never used as the practice clock.

| Activity | Stage | Frames | Playback | Evidence and limits |
| --- | --- | --- | --- | --- |
| Box breathing | Inhale | 1–15 | One-shot, then hold | Supplied breathing-sequence segment mapped to the controller's inhale state. |
| Box breathing | Optional hold | 16–30 | One-shot, then hold | Supplied breathing-sequence segment mapped to the optional hold state. |
| Box breathing | Exhale | 31–45 | One-shot, then hold | Supplied breathing-sequence segment mapped to the controller's exhale state. |
| Box breathing | Optional rest | 46–60 | One-shot, then hold | Supplied breathing-sequence segment mapped to the optional rest state. |
| Grounding | Feel | 1–8 | One-shot, then hold | The hand symbol is highlighted. |
| Grounding | See | 9–20 | One-shot, then hold | The eye symbol is highlighted. |
| Grounding | Hear | 21–40 | One-shot, then hold | The ear symbol is highlighted. |
| Grounding | Smell | 41–52 | One-shot, then hold | The nose symbol is highlighted. |
| Grounding | Taste | 53–60 | One-shot, then hold | The mouth symbol is highlighted. |
| Progressive muscle relaxation | Hands and forearms, ready | 1 | Static | Neutral seated pose. |
| Progressive muscle relaxation | Hands and forearms, gentle tension | 17–40 | One-shot, then hold | The supplied sequence highlights the hands/forearms. |
| Progressive muscle relaxation | Hands and forearms, release | 41–60 | One-shot, then hold | The visual returns to a relaxed pose. |
| Progressive muscle relaxation | Shoulders, face/jaw, abdomen, legs, feet | 60 | Static | No matching movement is supplied. These stages retain reviewed written guidance and must not be presented as demonstrated by this pose. |
| Cognitive reframing | Notice the thought | 1–16 | One-shot, then hold | The crossed-out thought cue fades; this does not evaluate the user's thought. |
| Cognitive reframing | Consider another possibility | 17–40 | One-shot, then hold | The check cue appears; this is illustrative, not a judgment. |
| Journaling | Writing | 1 | Static | The illustration stays still while the user writes. |
| Physical activity | Comfortable walking example | 1–60 | Loop | Optional ambient example only; it is not a speed or distance target. |

## Media inspection

- Each PNG is a 2048-by-2048 RGBA atlas arranged as 8 columns by 8 rows. Cells 1–60 contain frames; the final four cells are empty.
- Original videos are 512-by-512 VP9/yuv420p with no audio stream and run for about 3.81–3.89 seconds. Decoded frame counts range from 159 to 192 (about 41–50 frames per second); the `60fps` filenames do not describe the measured cadence.
- The selected physical-activity video is the supplied 192-frame variant. The duplicate physical-activity sprite sheets have matching SHA-256 hashes, so only one copy is stored here.
- H.264 MP4 derivatives use libx264 at CRF 16 without forcing a frame rate; they have the same frame counts and dimensions, and no audio (none is present in the sources). FFprobe duration differences are at most 21 ms (under 0.6%); source WebM files remain unchanged.
- Frame previews use the supplied 60-frame atlases at their source 4-second cycle. The video player uses browser-native controls and encoded timing; the local frame preview uses the same scene-specific atlas.

The standalone `MAGIREM-motion-studio-v2.html` file was inspected as text only. It identifies six activities and has no rights or provenance information. It was not executed or shipped with the application. No suitable source demonstration was found for 4-7-8 Breathing, Deep Belly Breathing, Body Scan Meditation, Mindful Observation, 5-Minute Meditation, Feet on Ground, or Cold Water Splash.
