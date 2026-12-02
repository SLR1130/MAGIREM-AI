# Coping Toolkit animation assets

The Toolkit uses local, original SVG illustrations for its 16 guided activities. The source SVGs live in `public/assets/coping/`; matching still posters in `public/assets/coping/posters/` keep the activity catalog motion-free. The runner inserts the animated source only after an activity opens, synchronizes breathing and guided focus states, pauses on user request or when the page is hidden, and stops playback when the runner closes. Reduced-motion mode presents a still frame.

| Activity | Runtime SVG |
| --- | --- |
| 4-7-8 Breathing | `four-seven-eight-breathing.svg` |
| Box Breathing | `box-breathing-animation.svg` |
| Deep Belly Breathing | `deep-belly-breathing.svg` |
| Body Scan Meditation | `body-scan-meditation.svg` |
| Mindful Observation | `mindful-observation.svg` |
| 5-Minute Meditation | `five-minute-meditation.svg` |
| 5-4-3-2-1 Grounding | `five-four-three-two-one-grounding.svg` |
| Grounding Technique (5-4-3-2-1) | `grounding-technique.svg` |
| Feet on Ground | `feet-on-ground.svg` |
| Cold Water Splash | `cold-water-splash.svg` |
| Progressive Muscle Relaxation | `progressive-muscle-relaxation.svg` |
| Journaling | `journaling.svg` |
| Expressive Journaling | `expressive-journaling.svg` |
| Take a Walk | `take-a-walk.svg` |
| Physical Activity | `physical-activity.svg` |
| Cognitive Reframing | `cognitive-reframing.svg` |

## Rive export status

The Box Breathing benchmark has an editable Rive CLI/RML source project at `rive/box-breathing/`. Its RML verification, inspection, and representative phase renders were completed locally. No signed `.riv` runtime asset is present: the installed CLI requires an authenticated Rive account for that export. No login, purchase, or hosted service was used. The remaining activity scenes are delivered as self-contained, locally animated SVG alternatives and are not represented as Rive state-machine projects.

## Provenance and licensing

These illustrations were authored for this repository and use no third-party image assets. A root `LICENSE` file was not present when this note was written, so no separate open-source license grant is claimed for the artwork; obtain the repository owner's approval before redistributing it outside this project.
