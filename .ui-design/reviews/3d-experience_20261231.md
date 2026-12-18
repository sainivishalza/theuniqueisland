# Design review: 3D / 360 / video / story

Focus: comprehensive. Platforms: phone, tablet, desktop. Reviewed on a demo island with generated artwork (no real photos).

## Found and fixed
Major
1. Views were a small text box with badges; easy to miss. Now large picture cards (360, video, 3D, story).
2. Drone video sat mid-page. An .mp4 is now the hero tile, muted, with a pause button.
3. 360 viewer had no scene picker or guidance. Added thumbnail strip, scene title, drag hint, slow turn until touched, keyboard focus trap.
4. Story had no sense of position or a way to enquire while reading. Added progress line, chapter dots (desktop), enquiry bar (phone).
5. Story loader waited on animation timing; it now waits only on images, 4 s at most.
Minor
6. Single-photo gallery left half the row empty.
7. Hero had no action buttons and fell back to a flat gradient without photos (now video or first 360 picture).
8. Motion: hero zoom, word reveal, slow pan on 360 scenes, scroll cue. All off with reduced motion.

## Not verified
Real phone (gyroscope, AR, smoothness), a real drone video in a live browser, reduced motion in a live browser, Lighthouse after these changes.

## Next
Real photos, 360 photos and video from owners will change the look far more than further styling.
