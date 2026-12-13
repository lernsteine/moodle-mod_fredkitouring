<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings for mod_fredkitouring (en).
 *
 * @package    mod_fredkitouring
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['adddocument'] = 'Add document';
$string['addpictures'] = 'Add pictures';
$string['apikey'] = 'API key';
$string['apikey_desc'] = 'Key of the FredKI® application, sent as bearer token.';
$string['apperror'] = 'This wish shows an error.';
$string['blockname'] = 'Name on the course page';
$string['build'] = 'Build it';
$string['building'] = 'FredKI® is building …';
$string['buildstep1'] = 'FredKI® writes the content …';
$string['buildstep2'] = 'FredKI® builds the function …';
$string['buildstep3'] = 'FredKI® checks everything …';
$string['cachedef_documents'] = 'Text of documents uploaded in the wish bar';
$string['change'] = 'Change';
$string['change_help'] = 'Describe in your own words what FredKI® should change, e.g. "Make the buttons bigger" or "Add five more questions". Leave it empty to keep the wish as it is.';
$string['changelabel'] = 'Anything to change?';
$string['changeplaceholder'] = 'e.g. Add a reset button';
$string['changewithfredki'] = 'Change with FredKI®';
$string['changing'] = 'FredKI® is changing it …';
$string['connection'] = 'Connection to FredKI®';
$string['connection_desc'] = 'FredKI® builds what trainers wish for. Any OpenAI-compatible chat completions endpoint works. FredKI® is freely available at https://github.com/lernsteine/FredKI.';
$string['discard'] = 'Discard';
$string['documentchars'] = '{$a} characters';
$string['documentempty'] = 'No readable text was found in the document. Scanned PDFs without a text layer cannot be read.';
$string['documentreading'] = 'reading …';
$string['documentshortened'] = 'only the first 100 pages';
$string['documenttoolarge'] = 'The document is too large. At most {$a}.';
$string['documenttype'] = 'This type of file cannot be read. Allowed: {$a}.';
$string['documentupload'] = 'The document could not be uploaded. Please try again.';
$string['documentwish'] = 'Practise the content of the document';
$string['drawnpicture'] = 'by FredKI®';
$string['endpoint'] = 'Endpoint URL';
$string['endpoint_desc'] = 'OpenAI-compatible address ending in /chat/completions. Leave empty to work with the sample only.';
$string['error:apptoolarge'] = 'The built page is too large.';
$string['error:connection'] = 'FredKI® could not be reached or did not answer in time ({$a}). Please try again.';
$string['error:documentgone'] = 'The uploaded document is no longer available. Please upload it again.';
$string['error:emptywish'] = 'Please describe your wish first.';
$string['error:image'] = 'A picture could not be used. Allowed are JPEG, PNG, WebP and GIF up to 1.5 MB.';
$string['error:imagesearch'] = 'The picture search did not answer ({$a}).';
$string['error:noai'] = 'There is no connection to FredKI® yet.';
$string['error:noapp'] = 'FredKI® did not return a usable page. Please try again, perhaps with a few more words.';
$string['error:noendpoint'] = 'There is no connection to FredKI®.';
$string['error:noscale'] = 'Wishes give points. Please choose the type Point or None.';
$string['error:toolarge'] = 'Too much data.';
$string['error:toomanyentries'] = 'This wish already holds the most entries possible.';
$string['example1'] = 'A pin board where everyone posts their learning goal';
$string['example2'] = 'A wheel that randomly picks a participant';
$string['example3'] = 'A vote with live result: which topic first?';
$string['example4'] = 'A checklist for the first working day';
$string['example5'] = '10 flash cards on customer service terms';
$string['examples'] = 'For example:';
$string['foundpicture'] = 'free picture';
$string['fredkitouring:addinstance'] = 'Add a FredKI® Touring wish';
$string['fredkitouring:manage'] = 'Change wishes and remove any entry';
$string['fredkitouring:play'] = 'Use wishes and store own data and entries';
$string['fredkitouring:view'] = 'See FredKI® Touring wishes';
$string['gradeself'] = 'Participants report their own points';
$string['gradeself_help'] = 'Tick this for wishes that score themselves, for example a quiz: the points a participant reaches go to the gradebook. Without the tick only trainers give points, for example in a teacher assessment. The points of a wish are converted to the maximum grade set here.';
$string['imagecredit'] = '"{$a->title}" by {$a->creator}, {$a->license}';
$string['imagecredits'] = 'Picture credits';
$string['imageendpoint'] = 'Image model endpoint';
$string['imageendpoint_desc'] = 'Optional. OpenAI-compatible address ending in /images/generations. Leave empty to use only the free picture search.';
$string['imagefreeonly'] = 'Only pictures without credit duty';
$string['imagefreeonly_desc'] = 'Use only pictures in the public domain or under CC0. Then no picture credits are needed, but fewer pictures are found.';
$string['imagekey'] = 'Image model key';
$string['imagekey_desc'] = 'Sent as bearer token to the image model.';
$string['imagemodel'] = 'Image model';
$string['imagemodel_desc'] = 'Optional name of the image model.';
$string['imagesearch'] = 'Free picture search (Openverse, Wikimedia Commons)';
$string['imagesearch_desc'] = 'FredKI® may look for free licensed photos for a wish on Openverse (api.openverse.org); if Openverse refuses (some data centres are blocked there), Wikimedia Commons is used. Only 1–3 English search words are sent. Pictures that need a credit are shown with title, author and licence below the wish. An image model above is used first, if set up.';
$string['imagesize'] = 'Picture size';
$string['imagesize_desc'] = 'Size the image model draws, e.g. 1024x1024.';
$string['insertblock'] = 'Insert into this section';
$string['inserting'] = 'Inserting …';
$string['insertsample'] = 'Insert the sample';
$string['model'] = 'Model';
$string['model_desc'] = 'Optional model name. Leave empty for FredKI® applications that set the model themselves.';
$string['modulename'] = 'FredKI® Touring';
$string['modulename_help'] = 'One plugin instead of twenty: tell FredKI® what you wish for. In editing mode each course section has "Wish for something …". Describe any function in your own words, e.g. a pin board, a vote, a learning game or a checklist. FredKI® builds it, you try it out right away, change it if you like and insert it. It then sits directly in the section in the look of your Moodle.';
$string['modulenameplural'] = 'FredKI® Touring wishes';
$string['name'] = 'Name';
$string['name_help'] = 'Shown in the course index and in lists. Leave empty to use the title FredKI® chose.';
$string['noai'] = 'FredKI® is not connected yet. You can insert a sample; an administrator can set up the connection in the plugin settings.';
$string['noinstances'] = 'There are no FredKI® Touring wishes in this course.';
$string['picturealt'] = 'What does the picture show?';
$string['pictures'] = 'Pictures';
$string['pictures_desc'] = 'Trainers can always upload pictures in the wish bar. In addition FredKI® can find free pictures (search) or draw them with an image model, at most three per wish.';
$string['picturesdownload'] = 'the pictures could not be downloaded';
$string['picturesfound'] = 'FredKI® found {$a} free pictures.';
$string['picturesmissing'] = 'FredKI® found {$a->found} of {$a->wanted} pictures. Reason: {$a->reason}';
$string['picturesnomatch'] = 'no suitable free picture for the search words';
$string['picturesnote'] = 'or drop or paste files here – FredKI® builds them in.';
$string['picturesoff'] = 'The picture search is switched off in the plugin settings. You can upload pictures yourself.';
$string['picturetoolarge'] = 'This picture is too large. Please use a smaller one.';
$string['pluginadministration'] = 'FredKI® Touring administration';
$string['pluginname'] = 'FredKI® Touring';
$string['previewnote'] = 'Preview: try everything out. Nothing is saved until you insert it.';
$string['privacy:metadata:core_grades'] = 'Points of people in a wish are sent to the gradebook.';
$string['privacy:metadata:entry'] = 'Shared entries of a person in a wish (e.g. posts, votes, ideas).';
$string['privacy:metadata:entry:data'] = 'The entry.';
$string['privacy:metadata:entry:timecreated'] = 'When the entry was made.';
$string['privacy:metadata:entry:userid'] = 'The person who made the entry.';
$string['privacy:metadata:fredki'] = 'Wishes, change requests and descriptions of pictures written by trainers are sent to FredKI® to build the function; search words for pictures go to Openverse or Wikimedia Commons, descriptions of pictures to draw go to the image model. No data of participants is sent.';
$string['privacy:metadata:fredki:document'] = 'Text from a document the trainer uploaded (the file itself is not stored).';
$string['privacy:metadata:fredki:wish'] = 'The wish or change request in the words of the trainer.';
$string['privacy:metadata:person'] = 'Data a trainer keeps for one person in a wish (e.g. a teacher assessment), which only this person sees, and the points of the person.';
$string['privacy:metadata:person:authorid'] = 'The person who stored the data or the points last.';
$string['privacy:metadata:person:data'] = 'The data of the trainer for this person.';
$string['privacy:metadata:person:grade'] = 'The points for the gradebook.';
$string['privacy:metadata:person:timemodified'] = 'When the data was last changed.';
$string['privacy:metadata:person:userid'] = 'The person the data is for.';
$string['privacy:metadata:response'] = 'Own data of a person in a wish (e.g. progress, notes, ticks).';
$string['privacy:metadata:response:data'] = 'The own data.';
$string['privacy:metadata:response:timemodified'] = 'When the data was last changed.';
$string['privacy:metadata:response:userid'] = 'The person.';
$string['privacy:person'] = 'Data of the trainer and points';
$string['privacy:response'] = 'Own data and entries';
$string['rebuild'] = 'Build again';
$string['removedocument'] = 'Remove document';
$string['removepicture'] = 'Remove picture';
$string['repair'] = 'Let FredKI® repair it';
$string['repairing'] = 'FredKI® is repairing an error …';
$string['resetanswers'] = 'Delete own data, shared entries, data of trainers and points';
$string['timeout'] = 'Waiting time (seconds)';
$string['timeout_desc'] = 'How long to wait for each answer of FredKI®. Building a wish takes two answers.';
$string['unsupported'] = 'This building block of an earlier version can no longer be shown. Please delete it and build it again with "Wish for something …".';
$string['wish'] = 'Your wish';
$string['wish_help'] = 'Describe in your own words what should appear in the course, e.g. "A pin board where everyone posts their learning goal". FredKI® builds it when you save.';
$string['wishbar'] = 'Wish for something …';
$string['wishhelp'] = 'Describe any function you wish for in this section. Pictures and documents (e.g. as a basis for test questions) can be added. FredKI® builds it, you try it right away.';
$string['wishplaceholder'] = 'What do you wish for here?';
$string['wishtitle'] = 'Wish for something in this section';
