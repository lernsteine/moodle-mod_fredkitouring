# Changes

## 1.0.7 (2026-12-13)
- Data a trainer keeps for single persons: `Touring.forPerson(id, object)`, `Touring.forPerson(id)` and
  `Touring.forAll()` for trainers, `Touring.forMe()` for the participant. Only this person and the trainers can read
  it; the server checks this. Use: teacher assessment next to a self-assessment, personal feedback, personal tasks.
- `Touring.people()` gives trainers the id of every participant.
- Grades: a wish can send points to the gradebook with `Touring.grade(points, max)` (the person looking, e.g. a
  quiz) or `Touring.grade(points, max, id)` (the trainer for one person). The points are converted to the maximum
  grade of the activity. New in the activity settings: grade (points) and "Participants report their own points".
  A wish whose data asks for a grade (`settings.grading`) turns the grade on when it is inserted.
- Backup, restore, course reset and privacy API include the new data.

## 1.0.6 (2026-12-11)
- Ready-made checklist `Touring.ui.checklist()`: ticks are stored per person and come back at the next visit.
- `Touring.keep()` / `Touring.restore()` store single values without overwriting other own data.
- Own data is saved faster and also when the page is left (sendBeacon).

## 1.0.5 (2026-12-11)
- Ready-made flash cards `Touring.ui.cards()` with front and back, turning, back and forth and "Got it" (stored).
  Flash card wishes always use them; FredKI® no longer builds its own cards without a back side.

## 1.0.4 (2026-12-11)
- Maturity: stable.

## 1.0.3 (2026-12-11)
- The wheel loads the course participants by itself (`Touring.ui.wheel(element, null, …)`) and always has a size.
- FredKI® writes no names of people into the content; a wish about people that ignores the participants is built
  again once.

## 1.0.2 (2026-12-11)
- While FredKI® builds a wish, the session lock is released: the trainer can keep using Moodle in other tabs.

## 1.0.1 (2026-12-11)
- Built wishes get the real participants of the course with `Touring.people()` (first names, own groups in separate
  groups mode, trainers left out). FredKI® no longer invents names, e.g. for a wheel of fortune.
- Ready-made wheel of fortune `Touring.ui.wheel()` in the colours of the theme.

## 1.0.0 (2026-12-11)
First release for the Moodle Plugins directory.

- "Wish for something …" bar in every course section (editing mode): describe any function in your own words,
  FredKI® builds it, you try it right away in a preview, change it in plain words and insert it.
- Built wishes sit directly in the course section without border, in the colours and font of the theme.
- Own data per person and shared entries for everyone in the course (pin boards, votes, ideas).
- Pictures: upload, drag and drop or paste; optional free picture search (Openverse, Wikimedia Commons) with a
  folded credit line; optional image model. Pictures fill their cards; no picture is used twice.
- Documents (PDF, Word, PowerPoint, OpenDocument, text) as a basis, e.g. for test questions.
- "Change with FredKI®" and "Let FredKI® repair it" below every wish.
- Backup and restore, privacy API, course reset, PHPUnit tests and continuous integration.

## 0.x (2026-12)
Development versions (scenario player, fixed building blocks, mini-apps). Upgrading from them removes their data;
building blocks of version 0.6 show a note and can be deleted.
