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
 * FredKI Touring: the bar "Wünsch dir was …" in every course section (editing mode).
 *
 * The trainer writes any wish, FredKI builds it, the preview works right away (data stays in memory),
 * the trainer can ask for changes and then puts it into the section.
 *
 * @module     mod_fredkitouring/wishbar
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define("mod_fredkitouring/wishbar", ["core/ajax", "core/notification", "core/str", "mod_fredkitouring/app"],
function(Ajax, Notification, Str, App) {
    "use strict";

    var getStrings = Str.getStrings || Str.get_strings;
    var SPARK = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
        'stroke-width="2" stroke-linecap="round"><path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5L18 18' +
        'M6 18l2.5-2.5M15.5 8.5L18 6"/></svg>';
    var KEYS = ["wishbar", "wishtitle", "wishhelp", "wishplaceholder", "build", "building", "buildstep1", "buildstep2",
        "buildstep3", "insertblock", "discard", "blockname", "noai", "insertsample", "inserting", "changelabel",
        "changeplaceholder", "change", "changing", "repairing", "examples", "example1", "example2", "example3",
        "example4", "example5", "previewnote", "rebuild", "addpictures", "picturesnote", "picturealt", "removepicture",
        "drawnpicture", "picturetoolarge", "adddocument", "documentreading", "documentchars", "removedocument",
        "documentshortened", "foundpicture"];
    var DOCTYPES = /\.(pdf|docx|odt|pptx|odp|txt|md|html?)$/i;

    /**
     * Make an uploaded picture smaller (at most 1600 px, JPEG) and return it as data URL.
     *
     * @param {File} file The file.
     * @return {Promise} Data URL.
     */
    var readPicture = function(file) {
        return new Promise(function(resolve, reject) {
            var reader = new FileReader();
            reader.onerror = reject;
            reader.onload = function() {
                var url = reader.result;
                // Small pictures and animations stay as they are.
                if (file.size <= 600000 || file.type === "image/gif") {
                    resolve(url);
                    return;
                }
                var img = new Image();
                img.onerror = reject;
                img.onload = function() {
                    var scale = Math.min(1, 1600 / Math.max(img.naturalWidth, img.naturalHeight));
                    var canvas = document.createElement("canvas");
                    canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
                    canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
                    var ctx = canvas.getContext("2d");
                    ctx.fillStyle = "#fff";
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    resolve(canvas.toDataURL("image/jpeg", 0.85));
                };
                img.src = url;
            };
            reader.readAsDataURL(file);
        });
    };

    var el = function(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) {
            e.className = cls;
        }
        if (text !== undefined) {
            e.textContent = text;
        }
        return e;
    };

    var call = function(method, args) {
        return Ajax.call([{methodname: method, args: args}])[0];
    };

    var sections = function() {
        var list = document.querySelectorAll('li.section[data-number], [data-for="section"][data-number]');
        var seen = [];
        return Array.prototype.filter.call(list, function(s) {
            if (seen.indexOf(s) >= 0) {
                return false;
            }
            seen.push(s);
            return true;
        });
    };

    var clock = function(seconds) {
        var m = Math.floor(seconds / 60);
        var sec = seconds % 60;
        return m + ":" + (sec < 10 ? "0" : "") + sec;
    };

    var bar = function(section, courseid, ai, s) {
        var number = Number(section.dataset.number);
        var wrap = el("div", "fkt-wish");
        var open = el("button", "fkt-wish-open");
        open.type = "button";
        open.innerHTML = SPARK;
        open.appendChild(document.createTextNode(" " + s.wishbar));
        open.setAttribute("aria-expanded", "false");
        var panel = el("div", "fkt-wish-panel");
        panel.hidden = true;
        var id = "fkt-wish-" + number;
        var title = el("div", "fkt-wish-title");
        title.innerHTML = SPARK;
        title.appendChild(document.createTextNode(" " + s.wishtitle));
        var label = el("label", "fkt-wish-help", ai ? s.wishhelp : s.noai);
        label.setAttribute("for", id);
        panel.appendChild(title);
        panel.appendChild(label);

        var text = el("textarea", "form-control fkt-wish-text");
        text.id = id;
        text.rows = 3;
        text.placeholder = s.wishplaceholder;
        var examples = el("div", "fkt-chips");
        examples.appendChild(el("span", "fkt-chips-label", s.examples));
        [s.example1, s.example2, s.example3, s.example4, s.example5].forEach(function(ex) {
            var chip = el("button", "fkt-chip", ex);
            chip.type = "button";
            chip.addEventListener("click", function() {
                text.value = ex;
                text.focus();
            });
            examples.appendChild(chip);
        });
        // Pictures: upload, drop or paste; FredKI builds them in.
        var pictures = [];
        var picbox = el("div", "fkt-pictures");
        var picinput = el("input");
        picinput.type = "file";
        picinput.accept = "image/jpeg,image/png,image/webp,image/gif";
        picinput.multiple = true;
        picinput.hidden = true;
        var picbutton = el("button", "btn btn-outline-secondary btn-sm fkt-pictures-add");
        picbutton.type = "button";
        picbutton.innerHTML = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" ' +
            'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" ' +
            'width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 8"/></svg>';
        picbutton.appendChild(document.createTextNode(" " + s.addpictures));
        var picnote = el("span", "fkt-pictures-note", s.picturesnote);
        // Documents: the text is read on the server and kept for this session only.
        var documents = [];
        var docinput = el("input");
        docinput.type = "file";
        docinput.accept = ".pdf,.docx,.odt,.pptx,.odp,.txt,.md,.html,.htm";
        docinput.multiple = true;
        docinput.hidden = true;
        var docbutton = el("button", "btn btn-outline-secondary btn-sm fkt-pictures-add");
        docbutton.type = "button";
        docbutton.innerHTML = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" ' +
            'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a2 2 0 0 0' +
            '-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>';
        docbutton.appendChild(document.createTextNode(" " + s.adddocument));
        var doclist = el("div", "fkt-docs");
        var drawDocuments = function() {
            doclist.innerHTML = "";
            documents.forEach(function(d, i) {
                var chip = el("span", "fkt-doc" + (d.loading ? " is-loading" : ""));
                chip.appendChild(el("span", "fkt-doc-name", d.name));
                chip.appendChild(el("span", "fkt-doc-info", d.loading ? s.documentreading :
                    s.documentchars.replace("{$a}", Number(d.chars).toLocaleString()) +
                    (d.shortened ? " \u00b7 " + s.documentshortened : "")));
                if (!d.loading) {
                    var x = el("button", "fkt-doc-remove", "\u00d7");
                    x.type = "button";
                    x.title = s.removedocument;
                    x.setAttribute("aria-label", s.removedocument + ": " + d.name);
                    x.addEventListener("click", function() {
                        documents.splice(i, 1);
                        drawDocuments();
                    });
                    chip.appendChild(x);
                }
                doclist.appendChild(chip);
            });
        };
        var checkUpload = function(r) {
            if (r.error || !r.token) {
                throw new Error(r.error || "Upload failed");
            }
            return r;
        };
        var addDocuments = function(files) {
            Array.prototype.slice.call(files || [], 0, Math.max(0, 5 - documents.length)).forEach(function(file) {
                var entry = {name: file.name, loading: true};
                documents.push(entry);
                drawDocuments();
                var form = new FormData();
                form.append("document", file);
                form.append("courseid", String(courseid));
                form.append("sesskey", window.M.cfg.sesskey);
                window.fetch(window.M.cfg.wwwroot + "/mod/fredkitouring/upload.php", {method: "POST", body: form,
                    credentials: "same-origin"}).then(function(r) {
                    return r.json();
                }).then(checkUpload).then(function(r) {
                    entry.loading = false;
                    entry.token = r.token;
                    entry.chars = r.chars;
                    entry.shortened = r.shortened;
                    drawDocuments();
                    return null;
                }).catch(function(err) {
                    documents.splice(documents.indexOf(entry), 1);
                    drawDocuments();
                    Notification.alert("", String(err && err.message || err));
                });
            });
        };
        docbutton.addEventListener("click", function() {
            docinput.click();
        });
        docinput.addEventListener("change", function() {
            addDocuments(docinput.files);
            docinput.value = "";
        });
        var tokens = function() {
            return documents.filter(function(d) {
                return d.token;
            }).map(function(d) {
                return d.token;
            });
        };
        var piclist = el("div", "fkt-pictures-list");
        var pichead = el("div", "fkt-pictures-head");
        pichead.appendChild(picbutton);
        pichead.appendChild(docbutton);
        pichead.appendChild(picnote);
        picbox.appendChild(pichead);
        picbox.appendChild(picinput);
        picbox.appendChild(docinput);
        picbox.appendChild(doclist);
        picbox.appendChild(piclist);

        var pictureMap = function() {
            var map = {};
            pictures.forEach(function(p) {
                map[p.name] = p.data;
            });
            return map;
        };
        var drawPictures = function() {
            piclist.innerHTML = "";
            pictures.forEach(function(p, i) {
                var item = el("div", "fkt-picture");
                var img = el("img");
                img.src = p.data;
                img.alt = "";
                var alt = el("input", "form-control form-control-sm");
                alt.value = p.alt;
                alt.placeholder = s.picturealt;
                alt.setAttribute("aria-label", s.picturealt);
                alt.addEventListener("input", function() {
                    p.alt = alt.value;
                });
                var remove = el("button", "fkt-picture-remove", "\u00d7");
                remove.type = "button";
                remove.title = s.removepicture;
                remove.setAttribute("aria-label", s.removepicture);
                remove.addEventListener("click", function() {
                    pictures.splice(i, 1);
                    drawPictures();
                });
                item.appendChild(img);
                item.appendChild(alt);
                if (p.drawn) {
                    item.appendChild(el("span", "fkt-picture-tag", p.credit ? s.foundpicture : s.drawnpicture));
                }
                item.appendChild(remove);
                piclist.appendChild(item);
            });
        };
        var addFiles = function(files) {
            var list = Array.prototype.filter.call(files || [], function(f) {
                return /^image\/(jpeg|png|webp|gif)$/.test(f.type);
            }).slice(0, Math.max(0, 8 - pictures.length));
            return Promise.all(list.map(readPicture)).then(function(results) {
                // Keep the order in which the pictures were chosen.
                results.forEach(function(data, i) {
                    if (data.length > 2000000) {
                        Notification.alert("", s.picturetoolarge);
                        return;
                    }
                    pictures.push({name: list[i].name.replace(/\.[a-z0-9]+$/i, "") || "bild", alt: "", data: data});
                });
                drawPictures();
                return null;
            }).catch(Notification.exception);
        };
        picbutton.addEventListener("click", function() {
            picinput.click();
        });
        picinput.addEventListener("change", function() {
            addFiles(picinput.files);
            picinput.value = "";
        });
        panel.addEventListener("dragover", function(e) {
            if (ai) {
                e.preventDefault();
                panel.classList.add("is-dropping");
            }
        });
        panel.addEventListener("dragleave", function() {
            panel.classList.remove("is-dropping");
        });
        panel.addEventListener("drop", function(e) {
            panel.classList.remove("is-dropping");
            if (ai && e.dataTransfer && e.dataTransfer.files.length) {
                e.preventDefault();
                var all = Array.prototype.slice.call(e.dataTransfer.files);
                addFiles(all.filter(function(f) {
                    return /^image\//.test(f.type);
                }));
                addDocuments(all.filter(function(f) {
                    return DOCTYPES.test(f.name);
                }));
            }
        });
        text.addEventListener("paste", function(e) {
            var files = e.clipboardData && e.clipboardData.files;
            if (files && files.length) {
                e.preventDefault();
                var all = Array.prototype.slice.call(files);
                addFiles(all.filter(function(f) {
                    return /^image\//.test(f.type);
                }));
                addDocuments(all.filter(function(f) {
                    return DOCTYPES.test(f.name);
                }));
            }
        });
        var described = function() {
            return pictures.map(function(p) {
                return {name: p.name, alt: p.alt || "", credit: p.credit || ""};
            });
        };
        var takeNames = function(r) {
            // The server gives the names as they are used in the page, in the order sent.
            (r.pictures || []).forEach(function(p, i) {
                if (pictures[i]) {
                    pictures[i].name = p.name;
                }
            });
            (r.images || []).forEach(function(p) {
                pictures.push({name: p.name, alt: p.alt, data: p.data, credit: p.credit || "", drawn: true});
            });
            drawPictures();
        };

        if (ai) {
            panel.appendChild(text);
            panel.appendChild(picbox);
            panel.appendChild(examples);
        }
        var actions = el("div", "fkt-wish-actions");
        var go = el("button", "btn btn-primary", ai ? s.build : s.insertsample);
        go.type = "button";
        actions.appendChild(go);
        panel.appendChild(actions);
        var status = el("div", "fkt-wish-status");
        status.setAttribute("aria-live", "polite");
        panel.appendChild(status);
        var result = el("div", "fkt-wish-result");
        result.hidden = true;
        panel.appendChild(result);

        var current = null; // Page as stored: html, name.
        var wish = "";
        var ticking = null;

        var busy = function(on, label, steps) {
            window.clearInterval(ticking);
            go.disabled = on;
            result.querySelectorAll("button, input").forEach(function(b) {
                b.disabled = on;
            });
            if (!on) {
                status.textContent = "";
                status.classList.remove("is-busy");
                return;
            }
            var start = Date.now();
            status.classList.add("is-busy");
            var tick = function() {
                var sec = Math.floor((Date.now() - start) / 1000);
                var step = steps ? steps[Math.min(steps.length - 1, Math.floor(sec / 25))] : label;
                status.textContent = step + " " + clock(sec);
            };
            tick();
            ticking = window.setInterval(tick, 1000);
        };

        var show = function(r, repaired) {
            current = r;
            result.innerHTML = "";
            result.hidden = false;
            if (r.note) {
                result.appendChild(el("div", "fkt-wish-picnote alert alert-info py-2 px-3 mb-0", r.note));
            }
            var nameid = id + "-name";
            var nl = el("label", "fkt-wish-label", s.blockname);
            nl.setAttribute("for", nameid);
            var name = el("input", "form-control");
            name.id = nameid;
            name.value = r.name;
            name.maxLength = 255;
            result.appendChild(nl);
            result.appendChild(name);

            result.appendChild(el("div", "fkt-wish-note", s.previewnote));
            var preview = el("div", "fkt-wish-preview");
            var frame = el("iframe", "fkt-frame");
            frame.title = r.name;
            preview.appendChild(frame);
            result.appendChild(preview);
            if (r.credits) {
                var credits = el("div", "fkt-credits");
                credits.innerHTML = r.credits;
                result.appendChild(credits);
            }
            App.mount(frame, r.document, {preview: true, courseid: courseid, images: pictureMap(), onError: function(errors) {
                if (!repaired && ai) {
                    busy(true, s.repairing);
                    call("mod_fredkitouring_build", {courseid: courseid, mode: "repair", html: current.html,
                        errors: errors, pictures: described()}).then(function(fixed) {
                        busy(false);
                        fixed.name = name.value || fixed.name;
                        show(fixed, true);
                        return null;
                    }).catch(function(err) {
                        busy(false);
                        Notification.exception(err);
                    });
                }
            }});

            if (ai) {
                var changeid = id + "-change";
                var cl = el("label", "fkt-wish-label", s.changelabel);
                cl.setAttribute("for", changeid);
                var row = el("div", "fkt-wish-change");
                var change = el("input", "form-control");
                change.id = changeid;
                change.placeholder = s.changeplaceholder;
                var changebtn = el("button", "btn btn-outline-primary", s.change);
                changebtn.type = "button";
                row.appendChild(change);
                row.appendChild(changebtn);
                result.appendChild(cl);
                result.appendChild(row);
                var doChange = function() {
                    var what = change.value.trim();
                    if (!what) {
                        change.focus();
                        return;
                    }
                    busy(true, s.changing);
                    call("mod_fredkitouring_build", {courseid: courseid, mode: "change", text: what, html: current.html,
                        pictures: described(), documents: tokens()}).then(function(r2) {
                            busy(false);
                            takeNames(r2);
                            wish += "\n" + what;
                            r2.name = name.value || r2.name;
                            show(r2, false);
                            return null;
                        }).catch(function(err) {
                            busy(false);
                            Notification.exception(err);
                        });
                };
                changebtn.addEventListener("click", doChange);
                change.addEventListener("keydown", function(e) {
                    if (e.key === "Enter") {
                        e.preventDefault();
                        doChange();
                    }
                });
            }

            var buttons = el("div", "fkt-wish-actions");
            var insert = el("button", "btn btn-primary", s.insertblock);
            insert.type = "button";
            var discard = el("button", "btn btn-secondary", s.discard);
            discard.type = "button";
            buttons.appendChild(insert);
            buttons.appendChild(discard);
            result.appendChild(buttons);
            insert.addEventListener("click", function() {
                busy(true, s.inserting);
                call("mod_fredkitouring_insert", {courseid: courseid, section: number, name: name.value.trim(),
                    html: current.html, wish: wish.trim(), images: pictures.map(function(p) {
                        return {name: p.name, alt: p.alt || "", data: p.data, credit: p.credit || ""};
                    })}).then(function(r3) {
                    window.location.hash = "module-" + r3.cmid;
                    window.location.reload();
                    return null;
                }).catch(function(err) {
                    busy(false);
                    Notification.exception(err);
                });
            });
            discard.addEventListener("click", function() {
                result.hidden = true;
                result.innerHTML = "";
                current = null;
                go.textContent = ai ? s.build : s.insertsample;
                text.focus();
            });
            go.textContent = ai ? s.rebuild : s.insertsample;
        };

        go.addEventListener("click", function() {
            var w = text.value.trim();
            if (documents.some(function(d) {
                return d.loading;
            })) {
                return;
            }
            if (ai && !w && !tokens().length) {
                text.focus();
                return;
            }
            wish = w;
            busy(true, s.building, ai ? [s.buildstep1, s.buildstep2, s.buildstep3] : null);
            // Pictures FredKI drew for an earlier try are not reused.
            pictures = pictures.filter(function(p) {
                return !p.drawn;
            });
            drawPictures();
            call("mod_fredkitouring_build", {courseid: courseid, mode: ai ? "create" : "sample", text: w,
                pictures: ai ? described() : [], documents: ai ? tokens() : []}).then(function(r) {
                    busy(false);
                    takeNames(r);
                    show(r, false);
                    return null;
                }).catch(function(err) {
                    busy(false);
                    Notification.exception(err);
                });
        });

        open.addEventListener("click", function() {
            panel.hidden = !panel.hidden;
            open.setAttribute("aria-expanded", panel.hidden ? "false" : "true");
            if (!panel.hidden && ai) {
                text.focus();
            }
        });
        wrap.appendChild(open);
        wrap.appendChild(panel);

        var list = section.querySelector('[data-for="cmlist"]');
        if (list && list.parentNode) {
            list.parentNode.insertBefore(wrap, list.nextSibling);
        } else {
            (section.querySelector(".content") || section).appendChild(wrap);
        }
    };

    /**
     * Add a wish bar to every section of the course page.
     *
     * @param {Number} courseid Course id.
     * @param {Boolean} ai Whether FredKI is connected.
     * @param {Object} who First name of the trainer.
     */
    var init = function(courseid, ai, who) {
        if (who) {
            App.setMe(who);
        }
        getStrings(KEYS.map(function(key) {
            return {key: key, component: "mod_fredkitouring"};
        })).then(function(list) {
            var s = {};
            KEYS.forEach(function(k, i) {
                s[k] = list[i];
            });
            sections().forEach(function(section) {
                if (!section.querySelector(":scope > .fkt-wish, :scope .content > .fkt-wish, .fkt-wish")) {
                    bar(section, courseid, ai, s);
                }
            });
            return null;
        }).catch(Notification.exception);
    };

    return {init: init};
});
