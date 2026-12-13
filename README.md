# FredKI® Touring (mod_fredkitouring)

**One plugin instead of twenty. Tell FredKI® what you wish for.**

FredKI® Touring lets trainers add any small function to a Moodle course just by describing it. In editing mode every
course section has a bar **"✨ Wish for something …"**. Write for example *"A pin board where everyone posts their
learning goal"*, *"A wheel that randomly picks a participant"*, *"A vote with live result"* or
*"10 test questions from this PDF"*. FredKI® builds it, you try it out right away, ask for changes in plain words and
insert it into the section.

## Features
- **Any wish**: learning games, quizzes, flash cards, pin boards, votes, checklists, timers, galleries and more.
- **Looks like Moodle**: the wish sits directly in the course section, like a text and media area, without border,
  in the colours, font and corner radius of the active theme. It can be moved, duplicated and backed up.
- **Data in Moodle**: own data per person (progress, notes, ticks) and shared entries everyone in the course sees
  (posts, votes, ideas). Entries can be removed by their authors and by trainers.
- **Personal data from the trainer**: trainers can keep data for single participants that only this person sees,
  e.g. a teacher assessment shown next to the self-assessment, personal feedback or a personal task.
- **Grades**: a wish can send points to the gradebook, given by the trainer (e.g. teacher assessment) or reached
  by the participant (e.g. a quiz). Set the maximum grade in the activity settings; the points of the wish are
  converted to it.
- **Pictures**: upload, drag and drop or paste pictures in the wish bar. Optionally FredKI® finds free licensed
  photos (Openverse, Wikimedia Commons) or draws them with an image model.
- **Documents as a basis**: PDF, Word, PowerPoint, OpenDocument, text or HTML, e.g. for test questions that are
  answerable from the document. Only the text is used; the file is not stored.
- **Change and repair**: "Change with FredKI®" below every wish; errors in a wish can be repaired by FredKI®.
- Also available as a normal activity ("Add an activity or resource") with a field for the wish.

## Safety
FredKI® writes the code of each wish. That is why every wish runs in a sandboxed frame without same-origin rights,
with a strict content security policy (no network, no form submission). It talks to Moodle only through a small,
checked message bridge for its own data. Built wishes never see Moodle sessions, tokens or other pages.

## Requirements
- Moodle 4.5 or later (tested up to 5.3).
- An AI endpoint that speaks the OpenAI chat completions format, designed for FredKI®, which is freely available at
  https://github.com/lernsteine/FredKI. FredKI® hosting is offered by LERNSTEINE® (https://fredki.com).

## Settings
Site administration > Plugins > Activity modules > FredKI® Touring
- Endpoint, API key, model and waiting time of the AI (a wish takes two to three answers; 300 seconds per answer
  is the default).
- Pictures: free picture search (off by default; only 1–3 English search words are sent), option to use only
  pictures without credit duty, optional image model (OpenAI compatible `/images/generations`).

## Privacy
Wishes, change requests, descriptions of pictures and text of uploaded documents written or uploaded by trainers
are sent to the AI endpoint. No data of participants is sent. Search words for pictures go to Openverse or Wikimedia
Commons if the picture search is switched on. Own data and shared entries of participants, data trainers keep for
single participants and points are stored in Moodle and covered by the privacy API.

## Languages
English is included. The German translation is provided through AMOS (lang.moodle.org).

## License
GNU GPL v3 or later. Third-party library: PdfParser (LGPL 3.0), see `thirdpartylibs.xml`.

© 2026 LERNSTEINE®
