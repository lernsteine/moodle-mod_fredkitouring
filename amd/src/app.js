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
 * FredKI Touring: shows built wishes directly in the course section.
 *
 * Each wish runs in a sandboxed frame without border and without same-origin rights. The frame takes the colours
 * and font of the Moodle theme, so it looks like part of the page. It talks to Moodle only through messages:
 * height, load, save, list, add, remove, people, forme, personload, personsave, personall, grade, error.
 * Only messages from the frame's own window are accepted.
 *
 * @module     mod_fredkitouring/app
 * @copyright  2026 LERNSTEINE
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define("mod_fredkitouring/app", ["core/ajax", "core/notification", "core/str"], function(Ajax, Notification, Str) {
    "use strict";

    var getStrings = Str.getStrings || Str.get_strings;
    var frames = [];
    var me = {name: "", manager: false};
    var aiAvailable = false;
    var themeCss = null;
    var listening = false;

    /**
     * Read colours and font of the Moodle theme from real elements of the page.
     *
     * @return {String} CSS for the frame.
     */
    var theme = function() {
        if (themeCss !== null) {
            return themeCss;
        }
        var probe = document.createElement("div");
        probe.setAttribute("aria-hidden", "true");
        probe.style.cssText = "position:absolute;left:-9999px;top:0;visibility:hidden";
        probe.innerHTML = '<button class="btn btn-primary">x</button><span class="text-success">x</span>' +
            '<span class="text-danger">x</span><span class="text-muted">x</span>' +
            '<div class="card" style="border-style:solid">x</div>';
        document.body.appendChild(probe);
        var css = function(sel, prop) {
            var el = probe.querySelector(sel);
            return el ? window.getComputedStyle(el).getPropertyValue(prop) : "";
        };
        var body = window.getComputedStyle(document.body);
        var root = window.getComputedStyle(document.documentElement);
        var vars = {
            "--fk-accent": css(".btn-primary", "background-color"),
            "--fk-on-accent": css(".btn-primary", "color"),
            "--fk-good": css(".text-success", "color"),
            "--fk-bad": css(".text-danger", "color"),
            "--fk-muted": css(".text-muted", "color"),
            "--fk-line": css(".card", "border-top-color"),
            "--fk-ink": body.getPropertyValue("color"),
            "--fk-font": body.getPropertyValue("font-family"),
            "--fk-size": body.getPropertyValue("font-size"),
            "--fk-radius": css(".btn-primary", "border-top-left-radius")
        };
        document.body.removeChild(probe);
        var out = [];
        Object.keys(vars).forEach(function(k) {
            var v = String(vars[k] || "").trim();
            // Only plain values: colours, font names, sizes.
            if (v && v !== "rgba(0, 0, 0, 0)" && v !== "transparent" && /^[\w\s,."'#%()-]+$/.test(v)) {
                out.push(k + ":" + v);
            }
        });
        if (root.getPropertyValue("--bs-primary") || vars["--fk-accent"]) {
            out.push("--fk-accent-2:var(--fk-accent)");
            out.push("--fk-tint:color-mix(in srgb,var(--fk-accent) 9%,#fff)");
            out.push("--fk-good-tint:color-mix(in srgb,var(--fk-good) 10%,#fff)");
            out.push("--fk-bad-tint:color-mix(in srgb,var(--fk-bad) 10%,#fff)");
        }
        themeCss = ":root{" + out.join(";") + "}";
        return themeCss;
    };

    /**
     * The page as the frame gets it: who is looking, and the theme after the design kit.
     *
     * @param {String} doc Document from the server.
     * @param {Object} who Person data for Touring.me.
     * @param {Object} pictures Pictures as data URLs by name.
     * @return {String}
     */
    var compose = function(doc, who, pictures) {
        var meScript = "<script>window.TOURING_ME=" + JSON.stringify(who).replace(/</g, "\\u003c") +
            ";window.TOURING_IMAGES=" + JSON.stringify(pictures || {}).replace(/</g, "\\u003c") + ";<" + "/script>";
        var style = '<style id="touring-theme">' + theme() + "</style>";
        var head = doc.search(/<head[^>]*>/i);
        if (head >= 0) {
            var end = doc.indexOf(">", head) + 1;
            doc = doc.slice(0, end) + meScript + doc.slice(end);
        } else {
            doc = meScript + doc;
        }
        var close = doc.toLowerCase().lastIndexOf("</head>");
        return close >= 0 ? doc.slice(0, close) + style + doc.slice(close) : doc + style;
    };

    var call = function(method, args) {
        return Ajax.call([{methodname: method, args: args}])[0];
    };

    var parse = function(text) {
        try {
            return JSON.parse(text);
        } catch (e) {
            return null;
        }
    };

    var copy = function(value) {
        return JSON.parse(JSON.stringify(value === undefined ? null : value));
    };

    /**
     * Answers in a preview: everything stays in memory, nothing is stored.
     *
     * @param {Object} f Frame record.
     * @param {String} type Message type.
     * @param {*} data Message data.
     * @return {Promise}
     */
    var answerPreview = function(f, type, data) {
        var mem = f.memory;
        var key = String(Number(data && data.id) || 0);
        switch (type) {
            case "load":
                return Promise.resolve(mem.own);
            case "save":
                mem.own = copy(data);
                return Promise.resolve(true);
            case "list":
                return Promise.resolve(copy(mem.entries));
            case "add":
                var entry = {id: ++mem.next, data: copy(data), name: me.name, mine: true,
                    time: Math.floor(Date.now() / 1000)};
                mem.entries.push(entry);
                return Promise.resolve(entry);
            case "remove":
                mem.entries = mem.entries.filter(function(e) {
                    return e.id !== Number(data);
                });
                return Promise.resolve(true);
            case "forme":
                return Promise.resolve(null);
            case "personload":
                return Promise.resolve(mem.persons[key] === undefined ? null : copy(mem.persons[key]));
            case "personsave":
                mem.persons[key] = copy(data ? data.data : null);
                return Promise.resolve(true);
            case "personall":
                return Promise.resolve(copy(mem.persons));
            case "grade":
                return Promise.resolve(true);
            default:
                return Promise.reject(new Error("Unknown request"));
        }
    };

    /**
     * Requests of trainers for one person or all persons.
     *
     * @param {Object} f Frame record.
     * @param {String} type Message type.
     * @param {*} data Message data.
     * @return {Promise}
     */
    var answerTrainer = function(f, type, data) {
        if (!f.canmanage) {
            return Promise.reject(new Error("Only trainers can do this"));
        }
        var payload = "";
        if (type === "personsave") {
            payload = JSON.stringify(data.data === undefined ? null : data.data);
            if (payload.length > 61440) {
                return Promise.reject(new Error("Too much data"));
            }
        } else if (type === "grade") {
            payload = gradeValue(data);
        }
        return call("mod_fredkitouring_data", {cmid: f.cmid, action: type, value: payload,
            userid: Number(data && data.id) || 0}).then(function(r) {
            return parse(r.result);
        });
    };

    var gradeValue = function(data) {
        return JSON.stringify({points: data && data.points !== undefined ? data.points : null, max: data && data.max || 0});
    };

    /**
     * Own data of the person: saving is collected and sent a little later.
     *
     * @param {Object} f Frame record.
     * @param {*} data Data to save.
     * @return {Promise}
     */
    var saveOwn = function(f, data) {
        var json = JSON.stringify(data === undefined ? null : data);
        if (json.length > 61440) {
            return Promise.reject(new Error("Too much data"));
        }
        f.pending = json;
        window.clearTimeout(f.timer);
        f.timer = window.setTimeout(function() {
            flush(f);
        }, 250);
        return Promise.resolve(true);
    };

    /**
     * Answers for a frame: on the course page through Moodle, in a preview only in memory.
     *
     * @param {Object} f Frame record.
     * @param {String} type Message type.
     * @param {*} data Message data.
     * @return {Promise}
     */
    var answer = function(f, type, data) {
        if (type === "people") {
            var people = Promise.resolve({result: "[]"});
            if (!f.preview) {
                people = call("mod_fredkitouring_data", {cmid: f.cmid, action: "people", value: ""});
            } else if (f.courseid) {
                people = call("mod_fredkitouring_people", {courseid: f.courseid});
            }
            return people.then(function(r) {
                return parse(r.result) || [];
            });
        }
        if (f.preview) {
            return answerPreview(f, type, data);
        }
        if (["personload", "personsave", "personall"].indexOf(type) >= 0 ||
                (type === "grade" && data && Number(data.id) > 0)) {
            return answerTrainer(f, type, data);
        }
        if (!f.canplay && type !== "list") {
            return Promise.resolve(type === "load" || type === "forme" ? null : false);
        }
        if (type === "save") {
            return saveOwn(f, data);
        }
        var value = "";
        if (type === "add") {
            value = JSON.stringify(data === undefined ? null : data);
        } else if (type === "remove") {
            value = String(Number(data) || 0);
        } else if (type === "grade") {
            value = gradeValue(data);
        }
        var run = type === "list" ? Promise.resolve() : flush(f);
        return run.then(function() {
            return call("mod_fredkitouring_data", {cmid: f.cmid, action: type, value: value, userid: 0});
        }).then(function(r) {
            return parse(r.result);
        });
    };

    var flush = function(f) {
        if (f.pending === null || f.pending === undefined) {
            return Promise.resolve();
        }
        var json = f.pending;
        f.pending = null;
        window.clearTimeout(f.timer);
        return call("mod_fredkitouring_data", {cmid: f.cmid, action: "save", value: json}).catch(Notification.exception);
    };

    /**
     * Send data that is still waiting when the page is left (a normal request could be cut off).
     *
     * @param {Object} f Frame record.
     */
    var beacon = function(f) {
        if (f.pending === null || f.pending === undefined) {
            return;
        }
        var json = f.pending;
        var cfg = window.M && window.M.cfg;
        if (!navigator.sendBeacon || !cfg) {
            flush(f);
            return;
        }
        f.pending = null;
        window.clearTimeout(f.timer);
        var url = cfg.wwwroot + "/lib/ajax/service.php?sesskey=" + encodeURIComponent(cfg.sesskey) +
            "&info=mod_fredkitouring_data";
        var body = JSON.stringify([{index: 0, methodname: "mod_fredkitouring_data",
            args: {cmid: f.cmid, action: "save", value: json}}]);
        if (!navigator.sendBeacon(url, new Blob([body], {type: "application/json"}))) {
            f.pending = json;
            flush(f);
        }
    };

    var onMessage = function(e) {
        var f = null;
        for (var i = 0; i < frames.length; i++) {
            if (frames[i].frame.contentWindow && e.source === frames[i].frame.contentWindow) {
                f = frames[i];
                break;
            }
        }
        var m = e.data || {};
        if (!f || !m.fkt) {
            return;
        }
        if (m.type === "height") {
            var h = Math.max(30, Math.min(6000, parseInt(m.data, 10) || 0));
            f.frame.style.height = h + "px";
            return;
        }
        if (m.type === "error") {
            var text = String(m.data || "").slice(0, 300);
            if (f.errors.length < 8 && f.errors.indexOf(text) < 0) {
                f.errors.push(text);
            }
            window.clearTimeout(f.errorTimer);
            f.errorTimer = window.setTimeout(function() {
                if (f.onError) {
                    f.onError(f.errors.slice());
                }
            }, 1500);
            return;
        }
        if (["load", "save", "list", "add", "remove", "people", "forme", "personload", "personsave", "personall",
            "grade"].indexOf(m.type) < 0) {
            return;
        }
        answer(f, m.type, m.data).then(function(result) {
            if (f.frame.contentWindow) {
                f.frame.contentWindow.postMessage({fkt: 1, id: m.id, data: result === undefined ? null : result}, "*");
            }
            return null;
        }).catch(function(err) {
            if (f.frame.contentWindow) {
                f.frame.contentWindow.postMessage({fkt: 1, id: m.id, error: String(err && err.message || err)}, "*");
            }
        });
    };

    /**
     * Show a page in a frame.
     *
     * @param {HTMLIFrameElement} frame The frame.
     * @param {String} doc Document from the server.
     * @param {Object} options cmid, courseid, canplay, preview, onError, images (data URLs by name).
     * @return {Object} Frame record.
     */
    var mount = function(frame, doc, options) {
        if (!listening) {
            listening = true;
            window.addEventListener("message", onMessage);
            var leave = function() {
                frames.forEach(function(f) {
                    if (!f.preview) {
                        beacon(f);
                    }
                });
            };
            window.addEventListener("pagehide", leave);
            document.addEventListener("visibilitychange", function() {
                if (document.visibilityState === "hidden") {
                    leave();
                }
            });
        }
        frames = frames.filter(function(f) {
            return f.frame !== frame && document.body.contains(f.frame);
        });
        var f = {
            frame: frame,
            cmid: options.cmid || 0,
            courseid: options.courseid || 0,
            canplay: !!options.canplay,
            canmanage: options.canmanage === undefined ? !!me.manager : !!options.canmanage,
            preview: !!options.preview,
            onError: options.onError || null,
            errors: [],
            pending: null,
            timer: null,
            errorTimer: null,
            memory: {own: null, entries: [], next: 0, persons: {}}
        };
        frames.push(f);
        frame.setAttribute("sandbox", "allow-scripts allow-forms");
        frame.setAttribute("referrerpolicy", "no-referrer");
        frame.srcdoc = compose(doc, {name: me.name, manager: f.preview || f.canmanage, preview: f.preview,
            graded: f.preview || !!options.graded}, options.images);
        return f;
    };

    /**
     * Controls under a built wish for trainers in editing mode: change it with FredKI or repair it.
     *
     * @param {HTMLElement} root The wish on the course page.
     * @param {Object} f Frame record.
     * @param {Object} s Strings.
     */
    var editControls = function(root, f, s) {
        var region = root.querySelector('[data-region="fkt-edit"]');
        if (!region || !aiAvailable) {
            return;
        }
        region.innerHTML = '<button type="button" class="btn btn-link btn-sm fkt-edit-open" aria-expanded="false"></button>' +
            '<div class="fkt-edit-panel" hidden><label class="sr-only visually-hidden"></label>' +
            '<div class="fkt-edit-row"><input type="text" class="form-control form-control-sm">' +
            '<button type="button" class="btn btn-primary btn-sm" data-action="change"></button></div>' +
            '<div class="fkt-edit-status small" aria-live="polite"></div></div>';
        var open = region.querySelector(".fkt-edit-open");
        var panel = region.querySelector(".fkt-edit-panel");
        var input = region.querySelector("input");
        var button = region.querySelector('[data-action="change"]');
        var status = region.querySelector(".fkt-edit-status");
        var id = "fkt-change-" + f.cmid;
        input.id = id;
        region.querySelector("label").setAttribute("for", id);
        region.querySelector("label").textContent = s.changelabel;
        input.placeholder = s.changeplaceholder;
        open.textContent = "✨ " + s.changewithfredki;
        button.textContent = s.change;
        open.addEventListener("click", function() {
            panel.hidden = !panel.hidden;
            open.setAttribute("aria-expanded", panel.hidden ? "false" : "true");
            if (!panel.hidden) {
                input.focus();
            }
        });
        var run = function(mode, text, errors) {
            button.disabled = true;
            status.textContent = mode === "repair" ? s.repairing : s.changing;
            var html = root.getAttribute("data-fkt-stored") || "";
            return call("mod_fredkitouring_build", {courseid: Number(root.dataset.courseid), mode: mode,
                text: text, html: html, errors: errors || []}).then(function(r) {
                    return call("mod_fredkitouring_insert", {courseid: Number(root.dataset.courseid), html: r.html,
                        wish: mode === "change" ? text : "", cmid: f.cmid});
                }).then(function() {
                    window.location.reload();
                    return null;
                }).catch(function(err) {
                    button.disabled = false;
                    status.textContent = "";
                    Notification.exception(err);
                });
        };
        button.addEventListener("click", function() {
            if (input.value.trim()) {
                run("change", input.value.trim());
            }
        });
        input.addEventListener("keydown", function(e) {
            if (e.key === "Enter") {
                e.preventDefault();
                button.click();
            }
        });
        f.onError = function(errors) {
            var note = root.querySelector(".fkt-app-error");
            if (note) {
                return;
            }
            note = document.createElement("div");
            note.className = "fkt-app-error alert alert-warning small";
            note.textContent = s.apperror + " ";
            var fix = document.createElement("button");
            fix.type = "button";
            fix.className = "btn btn-sm btn-outline-secondary";
            fix.textContent = s.repair;
            fix.addEventListener("click", function() {
                fix.disabled = true;
                run("repair", "", errors);
            });
            note.appendChild(fix);
            region.parentNode.insertBefore(note, region);
        };
    };

    var strings = null;
    var loadStrings = function() {
        if (!strings) {
            var keys = ["changewithfredki", "changelabel", "changeplaceholder", "change", "changing", "repairing",
                "apperror", "repair"];
            strings = getStrings(keys.map(function(k) {
                return {key: k, component: "mod_fredkitouring"};
            })).then(function(list) {
                var s = {};
                keys.forEach(function(k, i) {
                    s[k] = list[i];
                });
                return s;
            });
        }
        return strings;
    };

    /**
     * Start one built wish on the course page.
     *
     * @param {HTMLElement} root Element with data-fkt-app.
     */
    var start = function(root) {
        if (root.dataset.fktStarted) {
            return;
        }
        root.dataset.fktStarted = "1";
        var json = root.querySelector('script[data-region="page"]');
        var frame = root.querySelector("iframe");
        var doc = json ? parse(json.textContent) : null;
        if (!frame || typeof doc !== "string") {
            return;
        }
        var list = parse((root.querySelector('script[data-region="images"]') || {}).textContent || "[]") || [];
        loadPictures(list).then(function(pictures) {
            var f = mount(frame, doc, {cmid: Number(root.dataset.cmid), canplay: root.dataset.canplay === "1",
                canmanage: root.dataset.canmanage === "1", graded: root.dataset.graded === "1", images: pictures});
            if (root.dataset.editing === "1") {
                editing(root, f);
            }
            return null;
        }).catch(Notification.exception);
    };

    /**
     * Fetch the stored pictures of a wish and turn them into data URLs (the sandboxed page has no network).
     *
     * @param {Array} list [{name, url}]
     * @return {Promise} Pictures by name.
     */
    var loadPictures = function(list) {
        var out = {};
        if (!Array.isArray(list) || !list.length || !window.fetch) {
            return Promise.resolve(out);
        }
        return Promise.all(list.map(function(p) {
            return window.fetch(p.url, {credentials: "same-origin"}).then(function(r) {
                return r.ok ? r.blob() : null;
            }).then(function(blob) {
                if (!blob) {
                    return null;
                }
                return new Promise(function(resolve) {
                    var reader = new FileReader();
                    reader.onload = function() {
                        out[p.name] = reader.result;
                        resolve();
                    };
                    reader.onerror = function() {
                        resolve();
                    };
                    reader.readAsDataURL(blob);
                });
            }).catch(function() {
                return null;
            });
        })).then(function() {
            return out;
        });
    };

    /**
     * Start the controls for trainers in editing mode.
     *
     * @param {HTMLElement} root The wish on the course page.
     * @param {Object} f Frame record.
     */
    var editing = function(root, f) {
        var stored = root.querySelector('script[data-region="stored"]');
        if (stored) {
            root.setAttribute("data-fkt-stored", parse(stored.textContent) || "");
        }
        loadStrings().then(function(s) {
            editControls(root, f, s);
            return null;
        }).catch(Notification.exception);
    };

    var scan = function() {
        document.querySelectorAll("[data-fkt-app]").forEach(start);
    };

    return {
        /**
         * Start all built wishes on the page, also those the course editor adds later.
         *
         * @param {Object} who First name and whether the person is a trainer.
         * @param {Boolean} ai Whether FredKI is connected.
         */
        init: function(who, ai) {
            me = who || me;
            aiAvailable = !!ai;
            scan();
            if (window.MutationObserver) {
                var timer = null;
                new MutationObserver(function() {
                    window.clearTimeout(timer);
                    timer = window.setTimeout(scan, 150);
                }).observe(document.body, {childList: true, subtree: true});
            }
        },
        mount: mount,
        setMe: function(who) {
            me = who || me;
        }
    };
});
