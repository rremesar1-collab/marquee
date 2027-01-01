#!/usr/bin/env python3
"""
Marquee - "Your Name in Lights" for FPP   (version 3.1)
---------------------------------------------------------
Runs on your FPP master. Kids send their first name on your Marquee website.

  * While the show plays, this checks your website every 20 seconds.
  * When names are waiting, it tells FPP to play your short "Names in Lights"
    break right AFTER the current song finishes. Names never cover a song.
  * During the break it shows up to 6 names, one at a time, on your screens
    (any FPP Pixel Overlay Model: a matrix, a projector, a TV).
  * If your website has "Say each name out loud" on, it downloads each
    spoken name (made by your website with ElevenLabs) and plays it as the
    name goes up, optionally with a "talking faces" effect on your props.
  * It tells your website what FPP is playing (Show Control in WP Admin) and
    how its setup check went (Marquee -> Settings -> Names in Lights).

Your website never connects into your house: this script reaches out to it,
so no router ports need to be opened.

Easiest: install the Marquee plugin in FPP's Plugin Manager - it runs this script for you.
By hand: settings live in marquee_names.json next to this script. Download that file
from your website (Marquee -> Settings -> Names in Lights), or make it here with:
    python3 /home/fpp/media/scripts/marquee_names.py --setup

Install (once) - the full guide is "Marquee names - setup guide.txt":
  1. FPP -> Content Setup -> File Manager -> Scripts -> upload this file
     and marquee_names.json.
  2. FPP -> Content Setup -> Command Presets: FPPD_STARTED -> "Run Script"
     -> marquee_names.py
  3. Restart FPPD. The setup check shows on your website within a minute.
     Log: File Manager -> Logs -> marquee_names.log
"""
import json
import re
import os
import sys
import time
import urllib.error
import urllib.parse
import socket
import threading
import urllib.request

VERSION = "3.19.0"
HERE = os.path.dirname(os.path.abspath(__file__))
# Where the settings file may be: next to this script, or wherever FPP's File Manager
# put it (it files .json uploads under Uploads or Config, not Scripts).
# (Installed as the Marquee plugin, the settings come from the plugin itself and none of these are used.)
MEDIA = os.environ.get("MEDIADIR", "/home/fpp/media")
CONFIG_PLACES = [os.path.join(HERE, "marquee_names.json")] + [
    os.path.join(MEDIA, d, "marquee_names.json") for d in ("upload", "uploads", "config")]
CONFIG = os.environ.get("MARQUEE_NAMES_CONFIG", "")


def config_path():
    if CONFIG:
        return CONFIG
    for p in CONFIG_PLACES:
        if os.path.exists(p):
            return p
    return CONFIG_PLACES[0]
MASTER = os.environ.get("MARQUEE_FPP", "http://127.0.0.1")
LOCK = os.environ.get("MARQUEE_LOCK", "/tmp/marquee_names.pid")
PLUGIN = os.environ.get("MARQUEE_PLUGIN", "") == "1"          # started by the Marquee FPP plugin
LOGFILE = os.environ.get("MARQUEE_LOG", "/home/fpp/media/logs/marquee_names.log")
DATA = os.environ.get("MARQUEE_DATA", HERE)                   # break state (and the plugin's restart request)
MUSIC = os.environ.get("MARQUEE_MUSIC", "/home/fpp/media/music")   # spoken names are saved here (FPP plays media from this folder)
VOICE_PREFIX = "fpp-marquee-voice-"                                 # 3.19.0: every file this plugin makes in music starts with fpp-marquee-
NAME_FILES_DAYS = 30                                                # 3.19.0: files with kids' names in them are deleted after this many days
VOICE_KEEP = 300                                                    # newest clips kept on the FPP
UA = "Mozilla/5.0 (X11; Linux aarch64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36 FPP-Marquee/" + VERSION

DEFAULTS = {
    "site": "",                       # your website, e.g. https://yourshow.com/
    "key": "",                        # private key from Marquee -> Settings -> Names in Lights
    "break_playlist": "Names in Lights",
    "screens": [],                    # [{"name": "matrix", "fpp": "http://192.168.1.50", "model": "MatrixText"}]
    "names_start": 4.0,               # seconds into the break when the first name appears
    "slot": 3.75,                     # seconds per name
    "show_for": 3,                    # seconds each name stays up
    "max_names": 6,                   # names per break; the rest wait for the next one
    "max_width": 0.62,                # text stays inside this part of the screen (fraction of width)
    "max_height": 0.42,               # ... and of height
    "font": "",                       # "" picks a bold font automatically
    "scroll": "auto",                 # old setting (each screen has its own Text style now): "auto", "always" or "never"
    "check_every": 20,                # seconds between website checks during songs
    "voice": True,                    # play spoken names when the website sends them (false = never)
    "promo": "",                      # 3.18.11: a "send your name" sequence, skipped when names are waiting or just went up
    "cancel_stop": True,              # 3.18.7: canceling tonight on the website stops the show playlist on this FPP
    "canceled": False,                # 3.18.7: tonight is canceled (from the website)
    "canceled_night": "",             # 3.19.0: the show night that cancel is for (it ends by itself after)
    "canceled_t": 0.0,                # 3.19.0: when the website last said tonight is canceled
    "end_break": True,                # 3.18.4: the show stops for the night with names waiting: one last names break
    "show_end": 0,                    # 3.18.4: tonight's closing time from the website (a timestamp)
    "voice_volume": 0,                # -100..100, added to FPP's volume for the spoken names
    "voice_slot": 2,                  # FPP media stream slot for the names (slot 1 is the break's own music)
    "short_breaks": True,             # 1 or 2 names: use "<break playlist> 1" / "<break playlist> 2" if they exist
    "say_every_time": True,           # with fewer names than slots the screens repeat them: say them again each time
    "talk_effect": "",                # FPP effect (.eseq) that moves the singing faces while a name is spoken
    "mode": "break",                  # "break": a names break between songs; "live": during songs on a spare screen
    "live_show_for": 6,               # live mode: seconds each name stays up
    "only_playlists": [],             # names go up only while one of these playlists plays ([] = any playlist)
    "simple_break": False,            # no names break playlist on this FPP: make a simple one (no sequence needed)
    "break_own": False,               # the show's own names break audio: don't put the website's in the playlists, use the website's timing
    "own_start": 0,                   # your own break audio: seconds in when the intro ends (first name goes up); 0 = not set
    "own_end": 0,                     # ... and when the closing lines start. Names are said only in between;
                                      #   after that the screens show names already said, with no voice
    "repeat_names": True,             # 3.17.3: fewer names than spots: go round them again (False = each name once)
    "per_break": 6,                   # names in one break: fewer = each is up longer (spread over the same part of the break)
    "every": 1,                       # a names break after every this many songs (names collect in between)
    "music_slot": 1,                  # FPP media stream slot for the names break's own music (the break with no fixed timing)
    "flow": True,                     # Marquee's simple break: run it with no fixed timing when the website sent its parts
    "mix_names": False,               # 3.18: mix the spoken names into the break's music file a song ahead, so phone
                                      #   audio apps (PulseMesh) that play the show's files play the names too
}
MODE = {"mode": None, "show_for": None}   # what the website said last (it wins over the settings file)
ADVISORY = {"now": None, "last": 0.0}     # traffic & parking alert from Show Control, put on the screens now and then


def live():
    return (MODE["mode"] or S["mode"]) == "live"

S = dict(DEFAULTS)


LOGBUF = []          # the last log lines, for a Marquee Support session


_LAST_LOG = {"msg": "", "t": 0.0, "n": 0}


def log(*a):
    msg = " ".join(str(x) for x in a)
    now = time.time()
    if msg == _LAST_LOG["msg"] and now - _LAST_LOG["t"] < 60:   # the same line over and over (FPP busy): once a minute
        _LAST_LOG["n"] += 1
        return
    if _LAST_LOG["n"]:
        msg_n = _LAST_LOG["n"]
        _LAST_LOG["n"] = 0
        _write_log("(the line above repeated %d more time%s)" % (msg_n, "" if msg_n == 1 else "s"))
    _LAST_LOG.update({"msg": msg, "t": now})
    _write_log(msg)


def _write_log(msg):
    line = time.strftime("%Y-%m-%d %H:%M:%S ") + msg
    print(line, flush=True)
    LOGBUF.append(line)
    del LOGBUF[:-80]
    try:
        if not PLUGIN and os.path.exists(LOGFILE) and os.path.getsize(LOGFILE) > 500000:   # FPP rotates the plugin's log itself
            os.replace(LOGFILE, LOGFILE + ".old")
        with open(LOGFILE, "a") as f:
            f.write(line + "\n")
    except OSError:
        pass


# ------------------------------------------------------------ settings ----
def load_settings():
    """Read marquee_names.json. Returns a list of problems (empty = good)."""
    S.clear()
    S.update(DEFAULTS)
    cfg = config_path()
    if not os.path.exists(cfg):
        return ["no settings file. Download marquee_names.json from your website "
                "(Marquee -> Settings -> Names in Lights) and upload it in FPP -> File Manager "
                "(looked in: %s)" % ", ".join(sorted(set(os.path.dirname(p) for p in CONFIG_PLACES)))]
    try:
        with open(cfg) as f:
            data = json.load(f)
    except (OSError, ValueError) as e:
        return ["could not read %s: %s" % (cfg, e)]
    if isinstance(data, dict):
        S.update({k: v for k, v in data.items() if k in DEFAULTS})
    problems = []
    if not site_ok_scheme(str(S["site"])):
        # 3.19.0: http:// would send the private key and the kids' names unencrypted
        problems.append("the website address must start with https:// (http:// would send your private key and the names unencrypted)")
    if len(str(S["key"])) < 20:
        problems.append("the private key in the settings file is missing or too short")
    S["screens"] = clean_screens(S["screens"])
    break_timing()
    return problems


def load_settings_keep():
    """Settings-file problems for a re-check, without losing what the website sent since start-up."""
    keep = {k: S[k] for k in ("screens", "only_playlists", "simple_break", "break_own") + SITE_KEYS}
    problems = load_settings()
    S.update(keep)
    break_timing()
    return problems


def clean_screens(rows):
    screens = []
    for i, sc in enumerate(rows or []):
        if isinstance(sc, dict) and sc.get("fpp") and sc.get("model"):
            host = str(sc["fpp"]).strip()
            if not host.startswith("http"):
                host = "http://" + host
            pick = lambda k, ok, d: str(sc.get(k) or d) if str(sc.get(k) or d) in ok else d
            screens.append({"name": (str(sc.get("name") or "") or "screen %d" % (i + 1)).strip(), "fpp": host.rstrip("/"), "model": str(sc["model"]).strip(),
                            "style": pick("style", ("auto", "still", "scroll"), "auto"),
                            "size": pick("size", ("auto", "s", "m", "l", "xl", "custom"), "auto"),
                            "px": max(0, min(400, int(float(sc.get("px") or 0)))),
                            "scale": max(50, min(200, int(float(sc.get("scale") or 100)))),   # Text size fine-tune, percent (3.17+)
                            "speed": pick("speed", ("slow", "normal", "fast"), "normal"),
                            "bg": pick("bg", ("show", "black"), "show"),      # Behind the name (3.18.10)
                            "pics": pick("pics", ("on", "off"), "on")})       # kids' pictures with their names (3.18.14)
    return screens


def break_timing():
    if S.get("break_own"):
        return                                   # the show's own audio: the timing set on the website is the one
    st = break_state()
    if st.get("start") and st.get("slot"):     # timing of the break audio built on the website wins
        S["names_start"] = float(st["start"])
        S["slot"] = float(st["slot"])
        S["show_for"] = max(2.0, float(st["slot"]) - 0.6)


SITE_KEYS = ("break_playlist", "names_start", "slot", "show_for", "talk_effect", "scroll", "own_start", "own_end")


def site_config(cfg):
    """Your screens and timing as set on the website now (so changing them there needs no new settings file)."""
    if not isinstance(cfg, dict):
        return
    if "screens" in cfg:
        new = clean_screens(cfg.get("screens"))
        if new != LAST.get("screens"):
            log("screens from the website:", ", ".join("%s=%s on %s" % (x["name"], x["model"], x["fpp"]) for x in new) or "none")
            if "screens" in LAST:
                CHECK["want"] = CHECK["want"] or "changed"       # run the setup check again with the new screens
            LAST["screens"] = new
            _info.clear()
        S["screens"] = new
    if "break_own" in cfg:
        S["break_own"] = bool(cfg.get("break_own"))
    if cfg.get("every"):
        try:
            S["every"] = max(1, min(6, int(cfg["every"])))
        except (TypeError, ValueError):
            pass
    if cfg.get("per_break"):
        try:
            S["per_break"] = max(1, min(6, int(cfg["per_break"])))
        except (TypeError, ValueError):
            pass
    if "repeat_names" in cfg:
        S["repeat_names"] = bool(cfg.get("repeat_names"))
    if "simple_break" in cfg:
        S["simple_break"] = bool(cfg.get("simple_break"))
        LAST["site_simple"] = True                  # the website (Marquee 0.9+) has the "simple names break" switch
    if isinstance(cfg.get("only_playlists"), list):
        new = [str(p).strip() for p in cfg["only_playlists"] if str(p).strip()][:20]
        if new != S["only_playlists"]:
            log("names only during:", ", ".join(new) if new else "any playlist")
            if "only" in LAST:
                CHECK["want"] = CHECK["want"] or "changed"
            S["only_playlists"] = new
        LAST["only"] = True
    if cfg.get("break_playlist") not in (None, "") and str(cfg["break_playlist"]) != S["break_playlist"] and "bp" in LAST:
        CHECK["want"] = CHECK["want"] or "changed"
    LAST["bp"] = True
    if "mix_names" in cfg and bool(cfg.get("mix_names")) != bool(S.get("mix_names")):
        S["mix_names"] = bool(cfg.get("mix_names"))
        log("names mixed into the break music (for phone audio like PulseMesh):", "on" if S["mix_names"] else "off")
    # 3.18.4: one last names break when the show ends with names waiting, and tonight's closing time
    if "end_break" in cfg and bool(cfg.get("end_break")) != bool(S.get("end_break")):
        S["end_break"] = bool(cfg.get("end_break"))
        log("names still waiting when the show ends:", "one last names break" if S["end_break"] else "wait for the next show")
    if "show_end" in cfg:
        try:
            S["show_end"] = int(float(cfg.get("show_end") or 0))
        except (TypeError, ValueError):
            pass
    # 3.18.7: tonight canceled on the website (Show Control / Show Manager), and whether that stops the show here
    if "cancel_stop" in cfg:
        S["cancel_stop"] = bool(cfg.get("cancel_stop"))
    if "promo" in cfg:
        new = str(cfg.get("promo") or "").strip()[:100]
        if new != S.get("promo"):
            log("'send your name' sequence:", new or "none")
        S["promo"] = new
    if "canceled" in cfg:
        # 3.19.0: a cancel is for one night only. It's remembered with the night it was made for and the time the
        # website last said so, and ends by itself the next night (or if the website stops saying so for an hour),
        # even when the website can't be reached
        on = bool(cfg.get("canceled"))
        if on:
            S["canceled_night"], S["canceled_t"] = show_night(), time.time()
        if on != bool(S.get("canceled")):
            log("tonight's show is canceled on the website" if on else "tonight's show is back on (not canceled on the website)")
        S["canceled"] = on
    # 3.18.2: the spoken names' volume from the website (-60..+30, added to FPP's volume; also used in the mixed music)
    if "voice_volume" in cfg:
        try:
            vv = max(-60, min(30, int(float(cfg.get("voice_volume") or 0))))
        except (TypeError, ValueError):
            vv = int(S.get("voice_volume") or 0)
        if vv != int(S.get("voice_volume") or 0):
            S["voice_volume"] = vv
            log("voice volume from the website:", "%+d" % vv)
    if "talk_effect" in cfg and str(cfg.get("talk_effect") or "").strip() != str(S.get("talk_effect") or "").strip():
        # 3.17.6: the website's box is the one to go by, even emptied (an emptied box used to keep the old effects)
        S["talk_effect"] = str(cfg.get("talk_effect") or "").strip()
        log("talking faces effect from the website:", S["talk_effect"] or "none")
    for k in SITE_KEYS:
        if k != "talk_effect" and cfg.get(k) not in (None, ""):
            try:
                S[k] = str(cfg[k]) if isinstance(DEFAULTS[k], str) else float(cfg[k])
            except (TypeError, ValueError):
                pass
    # 3.16.2: the own-audio times set on the website, for the plugin's page on this FPP to show
    try:
        own = {"own_start": float(cfg.get("own_start") or 0), "own_end": float(cfg.get("own_end") or 0)}
    except (TypeError, ValueError):
        own = {"own_start": 0.0, "own_end": 0.0}
    if own != LAST.get("site_own"):
        LAST["site_own"] = own
        try:
            with open(os.path.join(DATA, "site_own.json"), "w") as f:
                json.dump(own, f)
        except OSError:
            pass
    break_timing()


# ---------------------------------------------------------------- HTTP ----
class _KeepPost(urllib.request.HTTPRedirectHandler):
    """Your website moved the request (http -> https, or with/without www): send it on as the same POST.
    Python would turn it into a GET and drop what the FPP sent (shown names, the setup check, its version),
    so the website only ever saw a ping."""
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        if req.data is not None and code in (301, 302, 303, 307, 308):
            old, new = urllib.parse.urlparse(req.full_url), urllib.parse.urlparse(newurl)
            same = lambda h: (h or "").lower()[4:] if (h or "").lower().startswith("www.") else (h or "").lower()
            if old.hostname and same(old.hostname) == same(new.hostname):        # the same website, only moved
                MOVED["to"] = "%s://%s/" % (new.scheme, new.netloc)
                return urllib.request.Request(newurl, data=req.data, headers=dict(req.header_items()), method="POST")
        return super().redirect_request(req, fp, code, msg, headers, newurl)


MOVED = {"to": "", "said": False}
_OPENER = urllib.request.build_opener(_KeepPost)


def site_ok_scheme(site):
    """https only (a test website on this computer is allowed on http)."""
    site = site.lower()
    return site.startswith("https://") or site.startswith(("http://127.0.0.1", "http://localhost"))


def site_url(action):
    """3.19.0: a request to your website. The private key never goes in the web address (it would end up in the
    web server's logs): it's sent in the request body and a header, by site_post."""
    return str(S["site"]).rstrip("/") + "/wp-admin/admin-ajax.php?action=" + action


def site_post(action, data=None, timeout=15):
    d = dict(data or {})
    d["key"] = str(S["key"])
    return http_json(site_url(action), d, timeout=timeout, key=True)


def http_json(url, data=None, timeout=15, key=False):
    if data is not None:
        data = urllib.parse.urlencode(data).encode()
    hdr = {"User-Agent": UA, "Accept": "application/json, text/plain, */*"}
    if key:
        hdr["X-Marquee-Key"] = str(S["key"])
    req = urllib.request.Request(url, data=data, headers=hdr)
    with _OPENER.open(req, timeout=timeout) as r:
        body = r.read().decode("utf-8", "replace")
    if MOVED["to"] and str(S.get("site", "")) and not str(S["site"]).startswith(MOVED["to"]):
        if not MOVED["said"]:
            log("your website moved this FPP's requests to %s - using that address from now on "
                "(download marquee_names.json again to save it)" % MOVED["to"])
            MOVED["said"] = True
        S["site"] = MOVED["to"]
    try:
        return json.loads(body or "null")
    except ValueError:
        if "captcha" in body.lower():
            raise RuntimeError("your web host's bot protection blocked the request (see the setup guide, 'Bot protection')")
        raise RuntimeError("expected JSON but got: " + body[:120].replace("\n", " "))


def fpp_get(host, path, timeout=5):
    return http_json(host.rstrip("/") + path, timeout=timeout)


def fpp_command(host, name, args, timeout=5):
    body = json.dumps({"command": name, "args": [str(a) for a in args]}).encode()
    req = urllib.request.Request(host.rstrip("/") + "/api/command", data=body,
                                 headers={"Content-Type": "application/json"})
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return r.read().decode("utf-8", "replace")


# ------------------------------------------------------------- website ----
def pull(done_ids, st=None, report=None):
    """Ask the website for waiting names; report the ones already shown, what FPP is doing, and the setup check."""
    t_start = time.time()
    data = {"done": ",".join(str(i) for i in done_ids)} if done_ids else {"ping": "1"}
    if st is not None:
        info = {"status": status_name(st), "playlist": playlist_name(st), "sequence": st.get("current_sequence", ""),
                # 3.13+: where the show is in "names break after every N songs", for the website's messages and buzz
                "played": SONGS["played"], "every": int(S.get("every") or 1), "queued": bool(QUEUED["on"]),
                # 3.17.3+: the names break is playing (the website buzzes kids' phones only then, never while idle)
                "in_break": bool(in_break(st)),
                # 3.17.6: names that fit in one break (the last one), so the website buzzes only the kids going up
                "spots": int(LAST.get("spots") or 0)}
        if time.time() - PL_SENT["t"] > 600:          # the playlist list, for the website's "Only during these playlists"
            pls = fpp_playlists()
            if pls:
                info["playlists"] = [str(p) for p in pls][:60]
                PL_SENT["t"] = time.time()
                # 3.10+: what the website needs to make setup easy (screens to pick from, the show playlist to suggest)
                info["script"] = VERSION
                info["fpp_version"] = str(st.get("version") or "")[:20]
                models = fpp_models()
                if models is not None:
                    info["models"] = models
                info["scheduled"] = fpp_scheduled()
                try:                                     # 3.18.11: for the website's "send your name" sequence picker
                    info["sequences"] = [str(x).rsplit(".", 1)[0] for x in (fpp_get(MASTER, "/api/sequence") or [])][:300]
                except Exception:
                    pass
        if TESTS["results"]:
            info["tested"] = TESTS["results"][-5:]
            TESTS["results"] = []
        data["fpp"] = json.dumps(info)
    if report is not None:
        data["report"] = json.dumps(report)
    sent = list(BREAKS["pending"])
    if sent:
        data["breaks"] = json.dumps(sent)              # 3.16+: what each names break did, for the website
    res = site_post("rr_names_pull", data)
    if sent and isinstance(res, dict) and res.get("success"):
        BREAKS["pending"] = [b for b in BREAKS["pending"] if b not in sent]
    if isinstance(res, dict) and isinstance(res.get("data"), dict):
        d = res["data"]
        if d.get("check") and str(d["check"]) != CHECK["done"]:      # "Check again" on the website
            CHECK["want"] = str(d["check"])
        t = d.get("test")
        if isinstance(t, dict) and t.get("id") and str(t["id"]) not in TESTS["done"]:
            TESTS["want"] = t
        if d.get("fast"):                                            # someone is setting up: check in more often for a bit
            FAST["until"] = time.time() + 180
    if not res or not res.get("success"):
        raise RuntimeError("website said: %s" % (res,))
    if isinstance(res["data"], dict):
        VOICE_ON["site"] = bool(res["data"].get("voice"))
        if res["data"].get("mode") in ("break", "live"):
            if MODE["mode"] and MODE["mode"] != res["data"]["mode"]:
                log("website switched names to", "during songs on the screens" if res["data"]["mode"] == "live" else "a names break between songs")
            MODE["mode"] = res["data"]["mode"]
        ADVISORY["now"] = res["data"].get("advisory") if isinstance(res["data"].get("advisory"), dict) else None
        if res["data"].get("live_show_for"):
            MODE["show_for"] = float(res["data"]["live_show_for"])
        site_config(res["data"].get("config"))
        if isinstance(res["data"].get("break"), dict):
            LAST["break"] = res["data"]["break"]
        sup = res["data"].get("support")
        SUPPORT["on"] = bool(isinstance(sup, dict) and sup.get("on"))
        if SUPPORT["on"]:
            try:
                support_answer(sup)
            except Exception as e:
                log("support view: could not send -", e)
        new = {t["slug"]: t for t in (res["data"].get("themes") or []) if isinstance(t, dict) and t.get("slug") and t.get("playlist")}
        if new != THEMES:
            THEMES.clear()
            THEMES.update(new)
        if t_start >= LATEST["t"]:
            LATEST.update(data=res["data"], t=t_start)
    if isinstance(res["data"], dict) and res["data"].get("break"):
        try:
            sync_break(res["data"]["break"])
        except Exception as e:
            log("could not set up the names break from the website:", e)
    return res["data"]


BREAKS = {"pending": []}    # what each names break did, waiting to be sent to the website


def break_report(kind, rows, note=""):
    """Remember what a names break did (each name: shown or not, said or why not) for the website."""
    BREAKS["pending"].append({"t": int(time.time()), "kind": kind, "names": rows[:12], "note": note[:200]})
    del BREAKS["pending"][:-10]


# --------------------------------------------------- break from website ----
STATE = os.path.join(DATA, "marquee_break_state.json")
BREAK_FILES = {"full": "fpp-marquee-break-full.wav", "short2": "fpp-marquee-break-2.wav", "short1": "fpp-marquee-break-1.wav"}
# 3.16+: the break's parts, for Marquee's simple break with no fixed timing: the intro (music comes in and the
# announcer's first line), soft music for under the names, and the closing (the announcer's last line, music out)
PART_FILES = {"intro": "fpp-marquee-break-intro.wav", "bed": "fpp-marquee-break-bed.wav", "outro": "fpp-marquee-break-outro.wav"}


def break_state():
    try:
        with open(STATE) as f:
            d = json.load(f)
        return d if isinstance(d, dict) else {}
    except (OSError, ValueError):
        return {}


def download(url, path, limit=40_000_000):
    req = urllib.request.Request(url, headers={"User-Agent": UA, "Accept": "audio/*,*/*"})
    with urllib.request.urlopen(req, timeout=60) as r:
        data = r.read(limit)
    if len(data) < 1000 or data[:4] not in (b"RIFF", b"ID3\x03", b"ID3\x04") and data[:1] != b"\xff":
        raise RuntimeError("the website sent back a page instead of audio (bot protection?)")
    tmp = path + ".part"
    with open(tmp, "wb") as f:
        f.write(data)
    os.replace(tmp, path)


def sync_break(b):
    """The website built new break audio: download it and set up the break playlists (full, 1 and 2 names)."""
    if not isinstance(b, dict) or not b.get("v") or not b.get("full") or S.get("break_own"):
        return
    st = break_state()
    if str(st.get("v")) == str(b["v"]) or in_break(master_status()):
        return
    bp = S["break_playlist"]
    base = fpp_playlist(bp)
    simple = is_simple(base, st) or (base is None and S["simple_break"] and not live())
    if base is None and not simple:
        raise RuntimeError("there's no playlist named '%s' on this FPP - add one with your names sequence in it" % bp)
    for k, name in BREAK_FILES.items():
        if not b.get(k):
            return
        download(b[k], os.path.join(MUSIC, name))
    flow = None
    if simple and all(b.get(k) for k in PART_FILES) and float(b.get("intro_secs") or 0) > 0 and float(b.get("outro_secs") or 0) > 0:
        try:
            for k, name in PART_FILES.items():
                download(b[k], os.path.join(MUSIC, name))
            flow = {"intro": float(b["intro_secs"]), "outro": float(b["outro_secs"]), "bed": float(b.get("bed_secs") or 60)}
        except Exception as e:
            log("could not download the names break parts (the break keeps its fixed timing):", e)
    if simple:                                  # Marquee's own names break: it just plays the new audio
        st.update({"v": str(b["v"]), "start": float(b.get("start") or S["names_start"]), "slot": float(b.get("slot") or S["slot"]),
                   "t": time.strftime("%Y-%m-%d %H:%M"), "simple": True})
        if flow:
            st["flow"] = flow
        else:
            st.pop("flow", None)
        st.pop("simple_sig", None)
        save_state(st)
        S["names_start"], S["slot"] = st["start"], st["slot"]
        S["show_for"] = max(2.0, st["slot"] - 0.6)
        ensure_simple_break()
        return
    entries = [e for e in (base.get("mainPlaylist") or []) if isinstance(e, dict) and e.get("sequenceName")]
    if not entries:
        raise RuntimeError("playlist '%s' has no sequence in it - add your names sequence to it first" % bp)
    if "backup" not in st:
        st["backup"] = base                    # the playlist as it was before Marquee changed it
        st["bp"] = bp
    for sfx in (" 1", " 2"):
        # 3.19.0: your own "Names in Lights 1" / "2" (ones Marquee didn't make) are kept too, so they can be put back
        key = "backup" + sfx.strip()
        if key not in st:
            old = fpp_playlist(bp + sfx)
            st[key] = old if isinstance(old, dict) and not str(old.get("desc") or "").startswith("Made by Marquee") else None
    entry = dict(entries[0])
    for n, (key, pl) in enumerate((("full", bp), ("short2", bp + " 2"), ("short1", bp + " 1"))):
        e = dict(entry)
        e["type"] = "both"
        e["mediaName"] = BREAK_FILES[key]
        new = dict(base)
        new["name"] = pl
        new["desc"] = "Made by Marquee from your '%s' playlist (Content Setup -> Marquee -> Put my playlist back undoes it)" % bp
        new["mainPlaylist"] = [e]
        new["leadIn"] = []
        new["leadOut"] = []
        save_playlist(pl, new)
    st.update({"v": str(b["v"]), "start": float(b.get("start") or S["names_start"]), "slot": float(b.get("slot") or S["slot"]),
               "seq": entry.get("sequenceName"), "t": time.strftime("%Y-%m-%d %H:%M")})
    save_state(st)
    S["names_start"], S["slot"] = st["start"], st["slot"]
    S["show_for"] = max(2.0, st["slot"] - 0.6)
    _playlists["t"] = 0
    log("names break updated from the website: '%s', '%s 2' and '%s 1' now play the new audio "
        "(names start at %ss, one every %ss)" % (bp, bp, bp, st["start"], st["slot"]))


def save_state(st):
    with open(STATE, "w") as f:
        json.dump(st, f, indent=1)


def fpp_playlist(name):
    """One playlist from this FPP, or None when there's no playlist by that name."""
    try:
        pl = fpp_get(MASTER, "/api/playlist/" + urllib.parse.quote(name))
    except urllib.error.HTTPError as e:
        if e.code == 404:
            return None
        raise
    if not isinstance(pl, dict) or (str(pl.get("Status", "")).lower() == "error" and not pl.get("mainPlaylist")):
        return None
    return pl


def delete_playlist(name):
    req = urllib.request.Request(MASTER.rstrip("/") + "/api/playlist/" + urllib.parse.quote(name), method="DELETE")
    urllib.request.urlopen(req, timeout=10).read()


def restore_playlists():
    """3.19.0: put the names break playlists back the way they were before Marquee changed them (the plugin page's
    button). Marquee leaves them alone after that, until you build new break audio on your website."""
    st = break_state()
    if not isinstance(st.get("backup"), dict):
        print("There's nothing to put back: Marquee hasn't changed your names break playlist.")
        return
    bp = st.get("bp") or S["break_playlist"]
    save_playlist(bp, st["backup"])
    for sfx in (" 1", " 2"):
        old = st.get("backup" + sfx.strip())
        try:
            if isinstance(old, dict):
                save_playlist(bp + sfx, old)
            elif fpp_playlist(bp + sfx) is not None:
                delete_playlist(bp + sfx)
        except Exception:
            pass
    for k in ("backup", "backup1", "backup2"):
        st.pop(k, None)
    st["restored"] = time.strftime("%Y-%m-%d %H:%M")
    save_state(st)
    log("your names break playlist '%s' was put back the way it was (from the plugin page)" % bp)
    print("restored")


def uninstall_playlists():
    """3.19.0, uninstall: your own names break playlists go back the way they were, and the playlists Marquee made
    (the simple break, the 1 and 2 name breaks, the mixed one) are deleted. Run before the files are removed."""
    try:
        if isinstance(break_state().get("backup"), dict):
            restore_playlists()
        for pl in fpp_playlists():
            d = fpp_playlist(pl)
            if isinstance(d, dict) and str(d.get("desc") or "").startswith("Made by Marquee"):
                delete_playlist(pl)
                print("deleted playlist", pl)
    except Exception as e:
        print("could not tidy the playlists:", e)


def save_playlist(name, data):
    req = urllib.request.Request(MASTER.rstrip("/") + "/api/playlist/" + urllib.parse.quote(name), data=json.dumps(data).encode(),
                                 headers={"Content-Type": "application/json"})
    urllib.request.urlopen(req, timeout=10).read()


# --------------------------------------------- simple break (no sequence) ----
SIMPLE_DESC = "Made by Marquee: names break with no sequence"


def is_simple(pl, st=None):
    """A names break playlist Marquee made itself (and nobody has put a sequence in since)."""
    if not isinstance(pl, dict):
        return False
    if str(pl.get("desc") or "") != SIMPLE_DESC:
        return False
    return not any(isinstance(e, dict) and e.get("sequenceName") for e in (pl.get("mainPlaylist") or []))


def simple_sig(st):
    return "%s|%s|%s|%s|%s" % ((st.get("v") or "") if st.get("simple") else "", float(S["names_start"]), float(S["slot"]), int(S["max_names"]),
                               "flow" if flow_ready(st) else "")


FLOW = {"on": False}     # a names break with no fixed timing is running right now


def flow_ready(st=None):
    """Marquee's simple break, with its parts from the website on this FPP: the script runs the break itself
    (intro, each name for as long as it needs, closing) instead of fitting names into fixed-length audio."""
    st = break_state() if st is None else st
    if not (S.get("flow") and S["simple_break"] and st.get("simple") and st.get("flow")) or S.get("break_own") or live():
        return False
    return all(os.path.exists(os.path.join(MUSIC, f)) for f in PART_FILES.values())


def save_flow_break(total):
    """The simple break playlist: a pause as long as this break (the show waits while the names go up)."""
    bp = S["break_playlist"]
    save_playlist(bp, {"name": bp, "desc": SIMPLE_DESC, "repeat": 0, "loopCount": 0, "leadIn": [], "leadOut": [],
                       "mainPlaylist": [{"type": "pause", "enabled": 1, "playOnce": 0, "duration": round(float(total), 1)}]})
    _playlists["t"] = 0


def ensure_simple_break():
    """No names break on this FPP? Make a simple one: the lights pause, the names go up on the screens,
    and the names break audio plays if it's been built on the website. A names break playlist the show
    already has is never touched. Returns a line for the log ('' = nothing to do)."""
    if live() or not S["simple_break"]:
        return ""
    bp = S["break_playlist"]
    base = fpp_playlist(bp)
    st = break_state()
    if base is not None and not is_simple(base):
        if st.get("simple"):                        # someone put a sequence in it: it's theirs now
            st.pop("simple", None)
            st.pop("simple_sig", None)
            save_state(st)
        return ""
    _playlists["t"] = 0
    have = fpp_playlists()
    sig = simple_sig(st)
    if base is not None and st.get("simple_sig") == sig and all("%s %d" % (bp, n) in have for n in (1, 2)):
        return ""
    if in_break(master_status()):
        return ""
    audio = bool(st.get("simple") and st.get("v"))
    flow = flow_ready(st)
    for key, pl, slots in (("full", bp, int(S["max_names"])), ("short2", bp + " 2", 4), ("short1", bp + " 1", 2)):
        if flow and pl == bp:
            save_flow_break(st.get("flow_total") or 30)
            continue
        if pl != bp:
            other = fpp_playlist(pl)
            if other is not None and not is_simple(other):
                continue                            # a short break of the show's own: leave it
        if audio and os.path.exists(os.path.join(MUSIC, BREAK_FILES[key])):
            entry = {"type": "media", "enabled": 1, "playOnce": 0, "mediaName": BREAK_FILES[key]}
        else:
            entry = {"type": "pause", "enabled": 1, "playOnce": 0,
                     "duration": round(float(S["names_start"]) + slots * float(S["slot"]) + 1.5, 1)}
        save_playlist(pl, {"name": pl, "desc": SIMPLE_DESC, "mainPlaylist": [entry], "leadIn": [], "leadOut": [],
                           "repeat": 0, "loopCount": 0})
    st.update({"simple": True, "simple_sig": sig})
    save_state(st)
    _playlists["t"] = 0
    if flow:
        msg = "made a simple names break: '%s' - the show pauses, the intro plays, each name goes up for as long as it needs, then the closing" % bp
    else:
        msg = "made a simple names break: '%s' (and '%s 1', '%s 2' for one or two names) - %s, then the names go up on your screens" % (
            bp, bp, bp, "the names break audio plays" if audio else "the show pauses")
    log(msg)
    return msg


# ------------------------------------------------------------- support ----
SUPPORT = {"on": False, "id": "", "sent": 0, "tests": set(), "done": set()}
LAST = {"break": None}
CHECK = {"want": "", "done": ""}           # a setup check the website asked for, or one owed after a settings change
TESTS = {"want": None, "done": set(), "results": []}   # "Send a test name" from the website
FAST = {"until": 0.0}
LATEST = {"data": None, "t": 0.0}          # the newest answer from the website (when that check-in started)
BG = {"thread": None, "result": None, "error": None, "done": [], "started": 0.0}
LASTCHK = {"list": None}                      # 3.16.1: the last setup check sent to the website
SCR = {"t": 0.0, "thread": None, "result": None}   # 3.16.1: screens are checked again every couple of minutes


def support_view():
    """What Marquee Support sees during a session: read-only facts about this FPP, no secrets."""
    st = master_status()
    cp = st.get("current_playlist") or {}
    view = {"v": VERSION, "t": int(time.time()),
            "status": status_name(st), "playlist": cp.get("playlist", "") if isinstance(cp, dict) else "",
            "sequence": st.get("current_sequence", ""), "song": st.get("current_song", ""),
            "fpp_version": st.get("version", "") or "", "mode": MODE["mode"] or "",
            "break_playlist": S["break_playlist"], "names_start": S["names_start"], "slot": S["slot"],
            "screens": [], "playlists": [], "log": LOGBUF[-60:], "plugin": PLUGIN, "sequences": []}
    try:
        view["sequences"] = [str(x) for x in (fpp_get(MASTER, "/api/sequence") or [])][:80]
    except Exception:
        pass
    try:
        view["playlists"] = [str(p) for p in (fpp_get(MASTER, "/api/playlists") or [])][:60]
    except Exception as e:
        view["playlists_error"] = str(e)[:120]
    for sc in S["screens"]:
        row = {"name": sc["name"], "fpp": sc["fpp"], "model": sc["model"]}
        try:
            m = fpp_get(sc["fpp"], "/api/overlays/model/" + urllib.parse.quote(sc["model"])) or {}
            row["size"] = "%s x %s" % (m.get("width", "?"), m.get("height", "?"))
            row["ok"] = True
        except Exception as e:
            row["ok"] = False
            row["error"] = str(e)[:120]
        view["screens"].append(row)
    return view


def support_answer(sup):
    """The website asked for a fresh view and/or a test name (only while the owner has support turned on)."""
    if str(sup.get("id", "")) != SUPPORT["id"]:   # a new support session: start counting again
        SUPPORT.update({"id": str(sup.get("id", "")), "sent": 0, "tests": set(), "done": set()})
    shown = []
    for t in (sup.get("tests") or [])[:3]:
        tid = str(t.get("id", ""))
        if not tid or tid in SUPPORT["tests"]:
            continue
        SUPPORT["tests"].add(tid)
        text = str(t.get("text") or "TEST")[:40]
        try:
            n = show(text, "#FFFFFF")
        except Exception as e:
            log("support: test name could not be shown -", e)
            n = 0
        log("support: test name", repr(text), "shown on %d screen(s)" % n)
        shown.append({"id": tid, "screens": n})
    acted, restart = [], False
    for a in (sup.get("actions") or [])[:3]:
        aid, do = str(a.get("id", "")), str(a.get("do", ""))
        if not aid or aid in SUPPORT["done"]:
            continue
        SUPPORT["done"].add(aid)
        ok, msg = support_action(do)
        log("support:", msg)
        acted.append({"id": aid, "ok": ok, "msg": msg[:200]})
        restart = restart or (do == "restart" and ok)
    want = int(sup.get("want") or 0)
    if not shown and not acted and want <= SUPPORT["sent"]:
        return
    SUPPORT["sent"] = max(want, SUPPORT["sent"])
    view = support_view()
    view["want"] = want
    view["tests"] = shown
    view["actions"] = acted
    site_post("marquee_support_fpp", {"view": json.dumps(view)})
    if restart:
        restart_self("restart asked for by Marquee Support")


def support_action(do):
    """The few fixes Marquee Support can ask for (only while the owner has a support session open)."""
    try:
        if do == "restart":
            return True, "names script restarting"
        if do == "check":
            checks, site_ok = run_checks(load_settings_keep())
            if site_ok:
                send_report(checks)
            bad = [c["msg"] for c in checks if not c["ok"]]
            return True, "setup check ran: " + ("all good" if not bad else "; ".join(bad))
        if do == "playlists":
            if live():
                return False, "names go up during songs, so there are no names break playlists to set up"
            if not LAST["break"]:
                return False, "no names break audio has been built on the website yet (Settings -> Names & FPP -> Names break audio)"
            st = break_state()
            st.pop("v", None)
            with open(STATE, "w") as f:
                json.dump(st, f, indent=1)
            sync_break(LAST["break"])
            return True, "names break playlists set up again: '%s', '%s 2' and '%s 1'" % ((S["break_playlist"],) * 3)
        return False, "unknown fix '%s' (update the names script)" % do
    except Exception as e:
        return False, "%s failed: %s" % (do, e)


def self_stamp():
    """When this script file last changed (a plugin update or a new copy put on by hand)."""
    try:
        st = os.stat(os.path.abspath(__file__))
        return (st.st_mtime, st.st_size)
    except OSError:
        return None


def restart_self(why):
    log(why)
    try:
        os.remove(LOCK)
    except OSError:
        pass
    os.execv(sys.executable, [sys.executable, os.path.abspath(__file__)] + sys.argv[1:])


# -------------------------------------------------------------- master ----
def master_status():
    try:
        return fpp_get(MASTER, "/api/fppd/status") or {}
    except Exception as e:
        log("could not read FPP status:", e)
        return {}


def status_name(st):
    """FPP's status_name, fixed for FPP 10.1.x: it can say "playing media" while a playlist is playing
    (status 1 with a current playlist). That's a playlist, so call it "playing"."""
    sn = str(st.get("status_name") or "")
    if sn.startswith("playing") and str(st.get("status")) == "1" and playlist_name(st):
        return "playing"
    return sn


def playlist_name(st):
    cp = st.get("current_playlist") or {}
    return cp.get("playlist", "") if isinstance(cp, dict) else ""


def in_break(st):
    if status_name(st) != "playing":
        return False
    pl = playlist_name(st)
    if pl == S["break_playlist"] or pl == mix_playlist() or pl in short_playlists().values() or pl in theme_playlists().values():
        return True
    seq = (st.get("current_sequence") or "").lower().replace("_", " ")
    return "names in lights" in seq


def elapsed(st):
    try:
        if "milliseconds_elapsed" in st:
            return float(st["milliseconds_elapsed"]) / 1000.0
        return float(st.get("seconds_elapsed", 0))
    except (TypeError, ValueError):
        return 0.0


_playlists = {"t": 0, "names": []}
PL_SENT = {"t": 0}


def seq_key(name):
    """A sequence name to compare: no folder, no extension, any case."""
    n = str(name or "").replace("\\", "/").rsplit("/", 1)[-1].strip().lower()
    return n[:-5] if n.endswith(".fseq") else n


def is_promo(st):
    """3.18.11: the "send your name" sequence picked on the website is playing."""
    return bool(S.get("promo")) and status_name(st) == "playing" and not in_break(st) \
        and seq_key(st.get("current_sequence")) == seq_key(S["promo"])


def who(item):
    """3.19.0: how a kid is named in the log: by number, never by name (the log shows on the plugin page and
    goes to the website during a support session). The website's Names in Lights list has the same numbers."""
    return "name #%s" % ((item or {}).get("id") or "?")


def show_night(t=None):
    """3.19.0: which show night a time belongs to (6 AM to 6 AM, so a night going past midnight is one night,
    and a cancel made in the morning is for that evening)."""
    return time.strftime("%Y-%m-%d", time.localtime((t or time.time()) - 6 * 3600))


def cancel_in_force():
    """3.19.0: tonight is canceled: only for the night the website said so, and only while the website said so in
    the last hour. So an offline website can never keep later shows from running."""
    if not S.get("canceled"):
        return False
    if S.get("canceled_night") != show_night() or time.time() - float(S.get("canceled_t") or 0) > 3600:
        S["canceled"] = False
        log("the cancel for the night of %s has ended - the show runs as usual" % (S.get("canceled_night") or "?"))
        return False
    return True


def names_allowed(st):
    """Names go up only while one of the chosen playlists plays (none chosen = any playlist)."""
    want = [p.lower() for p in (S.get("only_playlists") or [])]
    return not want or playlist_name(st).lower() in want


def fpp_playlists():
    """Playlist names on this FPP (cached for a minute)."""
    if time.time() - _playlists["t"] > 60:
        try:
            _playlists["names"] = fpp_get(MASTER, "/api/playlists") or []
            _playlists["t"] = time.time()
        except Exception:
            pass
    return _playlists["names"]


def fpp_models():
    """This FPP's Pixel Overlay Models with their size, for the website's screen picker:
    [{"name", "w", "h", "screen"}] - "screen" marks the ones that look like a matrix, panels, TV or projector.
    None when FPP can't be asked (an older FPP, or it's busy)."""
    try:
        raw = fpp_get(MASTER, "/api/overlays/models", timeout=10) or []
    except Exception:
        return None
    rows, seen = [], set()
    for m in raw if isinstance(raw, list) else []:
        n = (m.get("Name") or m.get("name")) if isinstance(m, dict) else m
        if not n or str(n) in seen:
            continue
        seen.add(str(n))
        row = {"name": str(n)[:60]}
        if isinstance(m, dict) and m.get("width"):
            row["w"], row["h"] = int(m.get("width") or 0), int(m.get("height") or 0)
            orient = str(m.get("Orientation") or "").lower()
        else:
            orient = ""
            if len(rows) < 40:                      # an older FPP lists names only: ask for each size
                try:
                    d = fpp_get(MASTER, "/api/overlays/model/" + urllib.parse.quote(str(n))) or {}
                    row["w"], row["h"] = int(d.get("width") or 0), int(d.get("height") or 0)
                except Exception:
                    pass
        w, h = row.get("w", 0), row.get("h", 0)
        named = any(k in str(n).lower() for k in ("matrix", "panel", "screen", "tv", "proj", "hdmi", "video", "sign", "marquee"))
        row["screen"] = bool(str(n).upper().startswith("FB") or named or (orient in ("horizontal", "vertical") and w >= 20 and h >= 8))
        rows.append(row)
    rows.sort(key=lambda r: (not r["screen"], r["name"].lower()))
    return rows[:150]


def fpp_scheduled():
    """Playlists FPP's scheduler runs, with how many items each has (the show is the long one,
    a static or background playlist is short): [{"name", "items"}]."""
    try:
        sched = fpp_get(MASTER, "/api/schedule") or []
    except Exception:
        return []
    found = []

    def walk(x):
        if isinstance(x, dict):
            if str(x.get("enabled", 1)) not in ("0", "false", "False") and isinstance(x.get("playlist"), str) and x["playlist"].strip():
                if x["playlist"] not in found:
                    found.append(x["playlist"])
            for v in x.values():
                if isinstance(v, (dict, list)):
                    walk(v)
        elif isinstance(x, list):
            for v in x:
                walk(v)
    walk(sched)
    out = []
    for name in found[:12]:
        row = {"name": name[:80], "items": 0}
        try:
            pl = fpp_get(MASTER, "/api/playlist/" + urllib.parse.quote(name)) or {}
            row["items"] = len(pl.get("mainPlaylist") or [])
        except Exception:
            pass
        out.append(row)
    return out


def short_playlists():
    """The short breaks that exist: {name count: playlist}, e.g. {1: "Names in Lights 1", 2: "Names in Lights 2"}."""
    if not S["short_breaks"]:
        return {}
    have = fpp_playlists()
    out = {}
    for n in (1, 2):
        name = "%s %d" % (S["break_playlist"], n)
        if name in have:
            out[n] = name
    return out


def break_length(st):
    """How long the break that is playing runs, in seconds (0 when FPP doesn't say)."""
    try:
        rem = float(st.get("seconds_remaining") or 0)
    except (TypeError, ValueError):
        rem = 0.0
    return elapsed(st) + rem if rem > 0 else 0.0


QUIET = {"until": 0.0}   # seconds into the break when the break's own voice (Santa's outro) starts


def slots_for(st):
    """Name spots in the break that is playing. Counted from the break's own length, so a sequence
    made with room for 3, 5 or 6 names gets every spot filled; a short break without a length that
    FPP reports says each of its 1 or 2 names twice."""
    want = int(S["max_names"])
    short = 0
    for n, name in short_playlists().items():
        if playlist_name(st) == name:
            want = n * 2
            short = want
    a, b = own_window()
    if b:
        # your own break audio: the names go in the quiet part between its intro and its closing,
        # as many as fit (about 3.3 seconds each), evenly spread
        n = max(1, int((b - a + 0.3) / 3.3))
        S["names_start"], S["slot"] = a, (b - a) / n
        S["show_for"] = max(2.0, S["slot"] - 0.6)
        want = n
    slots = want
    length = break_length(st)
    if length:
        fit = int((length - float(S["names_start"]) - 1.0) / float(S["slot"]))   # a second or so left for the outro
        if fit >= 1:
            slots = min(int(S["max_names"]), fit)
    if b:
        # 3.17.4: your own break audio sets where the names go; the break's full length (its closing, the
        # Kids' Corner part) is no room for more names, so never more spots than fit before the closing
        slots = min(slots, want)
    if short and not (b and S.get("repeat_names", True)):
        # a short break has room for each name twice and no more: its length also holds the announcer's
        # closing (several seconds, not one), so counting from the length would put names over it.
        # 3.18.6: with your own break audio and "Repeat names" on, the names fill your quiet part instead
        # (it's the same length in every break, so capping it left seconds of silence)
        slots = min(slots, short)
    # names are said only up to the closing; any spots after it show names already said, no voice
    QUIET["until"] = b if b else float(S["names_start"]) + slots * float(S["slot"])
    return slots


def own_window():
    """(first name at, closing starts at) for a show's own break audio, or (0, 0) when not set."""
    try:
        a, b = float(S.get("own_start") or 0), float(S.get("own_end") or 0)
    except (TypeError, ValueError):
        return 0.0, 0.0
    if a <= 0 or b < a + 2.5:
        return 0.0, 0.0
    return a, b


# ------------------------------------------------------ themed sequences ----
THEMES = {}      # slug -> {"name", "playlist", "start", "slot"} from the website
SKIPS = {}       # name id -> breaks it already waited through (it rides along in the next one)


def theme_playlists():
    """Themes whose playlist exists on this FPP: {slug: playlist}. A theme pointed at the names break
    playlist itself isn't a separate show: it plays the break (and its audio), so it's left out here
    and that break's own timing is used, not the theme row's."""
    have = fpp_playlists()
    own = {S["break_playlist"], S["break_playlist"] + " 1", S["break_playlist"] + " 2"}
    return {k: t["playlist"] for k, t in THEMES.items() if t["playlist"] in have and t["playlist"] not in own}


def name_theme(item):
    """The theme a name goes up in ('' = the classic break). A theme without a playlist on this FPP falls back to classic."""
    t = item.get("theme") or ""
    return t if t in theme_playlists() else ""


def eligible(names, theme):
    """Names that go up in a break of this theme: the ones that picked it, plus any that already waited a break."""
    return [n for n in names if name_theme(n) == theme or SKIPS.get(n.get("id"), 0) >= 1]


def plan_break(names):
    """Which playlist to play next: the theme the longest-waiting kid picked."""
    theme = name_theme(names[0]) if names else ""
    if theme:
        return theme_playlists()[theme]
    # a kid with a picture needs two turns (picture, then name), so counts as two:
    # one picture kid gets "Names in Lights 2" and goes up twice, like a name on its own
    need = sum(2 if (n.get("photo") and not NOPIC_ALL()) else 1 for n in eligible(names, ""))
    return short_playlists().get(need, S["break_playlist"])


def current_theme(st):
    pl = playlist_name(st)
    for k, name in theme_playlists().items():
        if name == pl:
            return k
    return ""


SONGS = {"key": None, "played": 0}       # songs finished while names wait (since the last names break)
WAITING = {"n": 0}                       # 3.16.3: names waiting at the last check-in; songs only count while there are some
QUEUED = {"on": False}                   # a names break is lined up after the current song


def count_songs(st):
    """Count the songs that finish while the show plays (not the names break itself)."""
    if status_name(st) != "playing" or in_break(st):
        return
    cp = st.get("current_playlist") or {}
    key = "%s|%s|%s" % (playlist_name(st), cp.get("index", "") if isinstance(cp, dict) else "", st.get("current_sequence") or st.get("current_song") or "")
    if SONGS["key"] is not None and key != SONGS["key"] and WAITING["n"] > 0:
        # 3.16.3: only songs that end while a name waits count, so the first name after a quiet
        # stretch waits the full "every N songs" too (before, it went up after the current song)
        SONGS["played"] += 1
    SONGS["key"] = key


def break_due(waiting):
    """Time for a names break after the current song? Every N songs, or sooner when a full break's worth is waiting."""
    every = int(S.get("every") or 1)
    # 3.18.12: "a full break's worth" is what one break holds (the website's "most names per break" too),
    # so on a busy night the names go up after every song
    full = min(int(S["max_names"]), int(S.get("per_break") or 6))
    return every <= 1 or SONGS["played"] >= every - 1 or waiting >= max(1, full)


def queue_break(names=None, start=False, now=False):
    # the short breaks for 1 or 2 names have to exist before picking one (just after switching to a
    # names break between songs they may not yet, and the full break would repeat 2 names to fill it)
    try:
        ensure_simple_break()
    except Exception as e:
        log("could not make the simple names break:", e)
    # "ifNotRunning" = true so a second request never stacks a second break
    pl = plan_break(names or [])
    bp = S["break_playlist"]
    if pl in (bp, bp + " 1", bp + " 2") and flow_ready():
        try:
            if is_simple(fpp_playlist(bp)):
                total = plan_flow(names or [])[1]
                save_flow_break(total)
                st = break_state()
                st["flow_total"] = total
                save_state(st)
                pl = bp
        except Exception as e:
            log("could not set the names break's length, using its fixed timing -", e)
    if pl in (bp, bp + " 1", bp + " 2"):
        # 3.18.3: 1 or 2 names get mixed in too (before, only the full break was, so a test with a
        # name or two never reached PulseMesh). The mixed break plays your own break audio, with the
        # names at its spots, so it stands in for the short breaks.
        mixed = make_mix(names or [])
        if mixed:
            pl = mixed
    if start:
        # 3.18.4: the show has stopped: start the names break on its own (not if something else is playing by then)
        fpp_command(MASTER, "Start Playlist", [pl, "false", "true"])
    elif now:
        # 3.18.8: the break was bumped by a Remote Falcon request: FPP pauses the song that just started,
        # plays the names break, then picks the song up right where it paused (nobody's pick is lost)
        fpp_command(MASTER, "Insert Playlist Immediate", [pl, 0, 0, "true"])
    else:
        fpp_command(MASTER, "Insert Playlist After Current", [pl, -1, -1, "true"])
    return pl


END_BREAK_NEAR = 20 * 60     # the show stopping this close to its closing time counts as the end of the night


def end_break(st):
    """3.18.4: the show just stopped. At the end of the night, with names still waiting, play the names break
    one last time for them (they won't be around for the next show). Stopping the show early to fix
    something doesn't count. 3.18.15: the end of the night is near the closing time in Show Hours, or FPP's
    scheduler ending the show by itself (a graceful stop), even when a static playlist starts right after.
    3.18.16: shows that run several times a night get it each time the schedule ends one (at most once an hour)."""
    if not S.get("end_break") or live():
        return
    end = int(S.get("show_end") or 0)
    near = bool(end) and abs(time.time() - end) <= END_BREAK_NEAR
    graceful = time.time() - LAST.get("graceful_t", 0) < 900
    # once a night at closing time; 3.18.16: once each time FPP's schedule ends the show, for shows that
    # run several times a night (a 40-minute show every hour, with a static playlist in between)
    key = end if near else "g" + time.strftime("%Y-%m-%d %H")
    if LAST.get("end_break_for") == key:
        return
    try:
        data = pull([], st) or {}
    except Exception as e:
        log("show ended - could not ask the website for names still waiting:", e)
        return
    names = data.get("names") or []
    if not names:
        return
    if not (near or graceful):
        log("the show stopped with %d name(s) waiting, but it's not near closing time in your Show Hours (%s) "
            "and FPP's schedule didn't end it, so no last names break" %
            (len(names), time.strftime("%I:%M %p", time.localtime(end)).lstrip("0") if end else "not set"))
        return
    LAST["end_break_for"] = key
    LAST["end_more_t"] = time.time()                # 3.18.17: more names than one break holds get more breaks
    LAST["end_rounds"] = 1
    try:
        other = status_name(st) == "playing"        # a static playlist started: pause it for the names, then it goes on
        pl = queue_break(names, now=True) if other else queue_break(names, start=True)
        log("the show ended with %d name(s) still waiting - one last names break: '%s'%s"
            % (len(names), pl, (" ('%s' picks up after)" % playlist_name(st)) if other else ""))
    except Exception as e:
        log("show ended with names waiting, but the last names break could not start:", e)


def end_break_more(st):
    """3.18.17: the last names break of the night held only some of the names waiting (each break has so many
    spots): once it's over, play it again for the rest, up to 5 more times."""
    if time.time() - LAST.get("end_more_t", 0) > 900 or LAST.get("end_rounds", 0) >= 6:
        LAST["end_more_t"] = 0
        return
    if time.time() - LAST.get("end_more_t", 0) < 25 or time.time() - LAST.get("end_more_check", 0) < 10 or in_break(st):
        return                                      # give the break just lined up time to start (and the shown names to be reported)
    sn = status_name(st)
    if sn.startswith("stopping") or (sn == "playing" and names_allowed(st)):
        LAST["end_more_t"] = 0                      # the show is back on: names go up the usual way
        return
    LAST["end_more_check"] = time.time()
    try:
        names = (pull([], st) or {}).get("names") or []
    except Exception:
        return
    if not names:
        LAST["end_more_t"] = 0
        return
    LAST["end_rounds"] = LAST.get("end_rounds", 0) + 1
    LAST["end_more_t"] = time.time()
    try:
        other = sn == "playing"
        pl = queue_break(names, now=True) if other else queue_break(names, start=True)
        log("%d more name(s) still waiting after the last names break - one more: '%s'" % (len(names), pl))
    except Exception as e:
        log("could not play one more names break for the names still waiting:", e)


# ------------------------------------ names mixed into the break's music ----
# 3.18: phone audio apps like PulseMesh don't hear the FPP: they play their own copy of each audio file,
# in step with the show. A spoken name played over the break never reaches them. So, a song ahead, the
# names going up next are mixed into a copy of the break's music, and the break plays that file. Speakers,
# FM and phones then all hear the same thing. Names that come in after it's made go up in the next break.
MIX = {"pl": "", "names": [], "slots": 0, "slot": 0.0, "start": 0.0, "until": 0.0, "turns": None, "first": 0,
       "says": {}, "file": "", "t": 0.0, "color": ""}
MIX_PREFIX = "fpp-marquee-names-mix-"


MIX_LEAD = 40      # 3.18.1: the break music with the names is made this many seconds before the song ends


def mix_later(st, names):
    """Seconds to wait before lining up a names break whose music gets the names mixed in (0 = line it up now)."""
    bp = S["break_playlist"]
    if mix_why_not(st) != "" or plan_break(names) not in (bp, bp + " 1", bp + " 2"):
        return 0
    try:
        rem = float(st.get("seconds_remaining") or 0)
    except (TypeError, ValueError):
        return 0
    return rem - MIX_LEAD if rem > MIX_LEAD else 0


def mix_playlist():
    return S["break_playlist"] + " (names mixed)"


def ffmpeg_bin():
    import shutil
    return shutil.which("ffmpeg") or ("/usr/bin/ffmpeg" if os.path.exists("/usr/bin/ffmpeg") else "")


def audio_length(path):
    """Seconds long an audio file is (from ffmpeg's report), 0 when it can't tell."""
    import subprocess
    try:
        r = subprocess.run([ffmpeg_bin(), "-hide_banner", "-i", path], stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=15)
        m = re.search(r"Duration: (\d+):(\d+):(\d+(?:\.\d+)?)", (r.stderr or b"").decode("utf-8", "replace"))
        if m:
            return int(m.group(1)) * 3600 + int(m.group(2)) * 60 + float(m.group(3))
    except Exception:
        pass
    return 0.0


def mix_why_not(st):
    """'' when the next break can have its names mixed into its music, else why not (for the log)."""
    if not S.get("mix_names"):
        return "off"
    if live():
        return "names go up during the songs (no names break)"
    if not S["voice"] or not VOICE_ON.get("site"):
        return "spoken names are off"
    if not own_window()[1]:
        return "this needs your own names break audio (First name at and Closing starts at, on the website)"
    if not ffmpeg_bin():
        return "this FPP has no ffmpeg"
    try:
        rem = float(st.get("seconds_remaining") or 0)
    except (TypeError, ValueError):
        rem = 0.0
    if status_name(st) == "playing" and 0 < rem < 12:
        return "the current song ends in %ds, too soon to make the file (the names are said over the break instead)" % rem
    return ""


def mix_plan(everyone):
    """The names, spots and turn length of the next names break (the same rules as when a break starts)."""
    a, b = own_window()
    n = max(1, int((b - a + 0.3) / 3.3))
    S["names_start"], S["slot"] = a, (b - a) / n
    S["show_for"] = max(2.0, S["slot"] - 0.6)
    slots = min(n, int(S["max_names"]))
    # 3.18.3: 1 or 2 names: each goes up twice, like in the short breaks (not repeated in every spot).
    # 3.18.6: only with "Repeat names to fill the break" off - with it on, the names fill the whole break
    # (one name said once and then 20 seconds of quiet was what people heard on PulseMesh)
    if not S.get("repeat_names", True):
        for k, name in short_playlists().items():
            if plan_break(everyone) == name:
                slots = min(slots, k * 2)
    cands = (eligible(everyone, "") or everyone)[:slots]
    if cands:
        need = max(max(need_secs(c.get("text", "")) + 0.4 for c in cands), max(say_secs(c) for c in cands) + 0.6)
        window = slots * float(S["slot"])
        if need > float(S["slot"]) + 0.05:
            fit = max(1, int(window // need))
            while fit < min(slots, len(cands)) and window / (fit + 1) >= 0.8 * need:
                fit += 1
            if fit < slots:
                S["slot"] = window / fit
                S["show_for"] = max(2.0, S["slot"] - 0.6)
                slots = fit
    return cands[:slots], slots, b


def mix_schedule(names, slots, outro_at):
    """When each name is said in the break, by the same rules as a live break (never over Santa).
    Returns (turns, first turns, {turn: (kid, clip file, seconds long, seconds into the break)})."""
    turns, first = plan_turns(names, slots, outro_at)
    even_turns(turns, slots)
    says, done, owed, with_pic = {}, set(), set(), set()
    voice_end = 0.0
    for k, (kind, item) in enumerate(turns):
        at = float(S["names_start"]) + k * float(S["slot"])
        iid = item.get("id")
        repeat = k >= first and iid in done
        sf = say_secs(item) or 2.0
        if kind == "pic":
            go = not repeat or iid in owed or (S["say_every_time"] and at >= voice_end and at + sf <= outro_at - 0.3)
        elif (k - 1, iid) in with_pic:
            go = False
        elif repeat and iid not in owed and (at < voice_end or at + sf > outro_at - 0.3):
            go = False
        else:
            go = S["say_every_time"] or not repeat or iid in owed
        if go:
            t = max(at, voice_end + 0.15)
            if t > at and t + sf > outro_at - 0.3:
                owed.add(iid)                        # no time before the closing: said on its next turn
            else:
                clip = voice_file(item)
                if clip:
                    says[k] = (item, clip, sf, t)
                    voice_end = t + sf
                    owed.discard(iid)
        if kind == "pic":
            with_pic.add((k, iid))
        done.add(iid)
    return turns, first, even_says(says, {it.get("id") for _, it in turns})


def mix_audio(media, says, out_path):
    """ffmpeg: the break's music with each spoken name laid over it at its time. Returns '' or the error."""
    import subprocess
    vol = max(0.1, 1.0 + float(S["voice_volume"]) / 100.0)
    # 3.19.0: lowest priority and one thread, so making the mix never slows down the show that's playing
    args = (["nice", "-n", "19"] if os.path.exists("/usr/bin/nice") or os.path.exists("/bin/nice") else []) + \
        [ffmpeg_bin(), "-y", "-hide_banner", "-loglevel", "error", "-threads", "1", "-i", media]
    parts = ["[0:a]aformat=sample_rates=44100:channel_layouts=stereo[m]"]
    labels = "[m]"
    for j, k in enumerate(sorted(says)):
        item, clip, sf, t = says[k]
        ms = int(round(t * 1000))
        args += ["-i", os.path.join(MUSIC, clip)]
        parts.append("[%d:a]aformat=sample_rates=44100:channel_layouts=stereo,volume=%.2f,adelay=%d|%d[v%d]" % (j + 1, vol, ms, ms, j))
        labels += "[v%d]" % j
    parts.append("%samix=inputs=%d:duration=first:dropout_transition=0:normalize=0[out]" % (labels, len(says) + 1))
    args += ["-filter_complex", ";".join(parts), "-map", "[out]", "-c:a", "libmp3lame", "-b:a", "192k", "-f", "mp3", out_path]
    r = subprocess.run(args, stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=60)
    if r.returncode != 0 or not os.path.exists(out_path) or os.path.getsize(out_path) < 10000:
        return (r.stderr or b"").decode("utf-8", "replace").strip()[-200:] or "no file made"
    return ""


def make_mix(everyone):
    """Mix the next break's names into its music and point a copy of the break playlist at that file.
    Returns the playlist to play, or '' (the break plays as usual, with the names said over it)."""
    MIX["pl"] = ""
    st = master_status()
    why = mix_why_not(st)
    if why:
        if why != "off" and time.time() - LAST.get("mix_said", 0) > 600:
            LAST["mix_said"] = time.time()
            log("names not mixed into the break music -", why)
        return ""
    bp = S["break_playlist"]
    try:
        base = fpp_playlist(bp)
        entries = [e for e in ((base or {}).get("mainPlaylist") or []) if isinstance(e, dict) and e.get("sequenceName")]
        media = entries[0].get("mediaName") if entries else ""
        if not media or not os.path.exists(os.path.join(MUSIC, media)):
            log("names not mixed into the break music - the '%s' playlist has no audio file with its sequence" % bp)
            return ""
        names, slots, outro_at = mix_plan(everyone)
        if not names:
            return ""
        # 3.18.18: keep this break's timing with the mix. A check-in with the website in the background
        # (while ffmpeg makes the file) puts the website's timing back, and the names went up on that one
        # instead - short turns scrolling past while the voice was still on the first name.
        m_start, m_slot = float(S["names_start"]), float(S["slot"])
        alen = audio_length(os.path.join(MUSIC, media))
        if alen and outro_at > alen - 0.5 and time.time() - LAST.get("len_said", 0) > 1800:
            LAST["len_said"] = time.time()
            log("the names run to %.1fs, but the break audio (%s) is only %.1fs long - the last name gets cut off. "
                "Check 'Closing starts at' on the website" % (outro_at, media, alen))
        S["names_start"], S["slot"] = m_start, m_slot
        turns, first, says = mix_schedule(names, slots, outro_at)
        m_slot = float(S["slot"])          # 3.18.19: the turns may be longer (whole rounds): the mix uses these
        if not says:
            log("names not mixed into the break music - no spoken names to mix")
            return ""
        t0 = time.time()
        out = MIX_PREFIX + time.strftime("%H%M%S") + ".mp3"
        tmp = os.path.join(MUSIC, "fpp-marquee-mix.part")
        err = mix_audio(os.path.join(MUSIC, media), says, tmp)
        if err:
            log("names not mixed into the break music - ffmpeg:", err)
            return ""
        os.replace(tmp, os.path.join(MUSIC, out))
        mine = dict(base)
        e = dict(entries[0])
        e["type"] = "both"
        e["mediaName"] = out
        mine["name"] = mix_playlist()
        mine["desc"] = "Made by Marquee: the names break with the next names mixed into its music (remade before each break)"
        mine["mainPlaylist"] = [e]
        save_playlist(mix_playlist(), mine)
        _playlists["t"] = 0
        MIX.update(pl=mix_playlist(), names=names, slots=slots, slot=m_slot, start=m_start,
                   until=outro_at, turns=turns, first=first, says=says, file=out, t=time.time())
        # older breaks' files go (FPP and PulseMesh only need the next one)
        try:
            for f in os.listdir(MUSIC):
                if f.startswith(MIX_PREFIX) and f != out and os.path.getmtime(os.path.join(MUSIC, f)) < time.time() - 1200:
                    os.remove(os.path.join(MUSIC, f))
        except OSError:
            pass
        log("names mixed into the break music (%s, made in %.1fs): %s" % (out, time.time() - t0, ", ".join(who(n) for n in names)))
        return mix_playlist()
    except Exception as e:
        log("names not mixed into the break music -", e)
        return ""


# ------------------------------------------------ break with no fixed timing ----
FLOW_MAX_NAMES_SECS = 48.0     # the most time the names get in one break; anyone left goes up in the next


def turn_secs(item):
    """How long one kid's turn is in a break with no fixed timing: the picture while the name is said (if any),
    then the name, up long enough to be read and to be said, never less than 3 seconds."""
    try:
        say_for = max(0.5, min(8.0, float(item.get("say_for") or 2.0))) if (item.get("audio") and S["voice"]) else 0.0
    except (TypeError, ValueError):
        say_for = 2.0
    pic = bool(item.get("photo")) and not NOPIC_ALL()
    name = max(3.0, need_secs(item.get("text", "")) + 0.4, 0.0 if pic else say_for + 1.0)
    return (max(3.0, say_for + 1.0) if pic else 0.0) + name, pic, say_for, name


def plan_flow(names):
    """Which names go in the next break with no fixed timing, and how long the whole break is."""
    f = break_state().get("flow") or {}
    go = eligible(names, "") or list(names)
    most = min(int(S["max_names"]), int(S.get("per_break") or 6))
    plan, used = [], 0.0
    for item in go[:most]:
        t = turn_secs(item)[0]
        if plan and used + t > FLOW_MAX_NAMES_SECS:
            break
        plan.append(item)
        used += t
    total = float(f.get("intro") or 4) + used + float(f.get("outro") or 5) + 1.2
    return plan, round(total, 1)


def music(part, stop=False):
    try:
        if stop:
            fpp_command(MASTER, "Stop Media", [PART_FILES[part]], timeout=2)
        else:
            fpp_command(MASTER, "Play Media", [PART_FILES[part], 1, 0, int(S["music_slot"])], timeout=3)
    except Exception as e:
        if not stop:
            log("could not play the names break %s:" % part, e)


def _run_flow(color):
    """Marquee's simple break, with no fixed timing: intro, then each name for as long as it needs, then the
    closing. The show waits on a pause made just as long as this break when it was lined up."""
    st0 = break_state()
    f = st0.get("flow") or {}
    intro, outro = float(f.get("intro") or 4), float(f.get("outro") or 5)
    total = float(st0.get("flow_total") or 30)
    try:
        fresh = LATEST["data"] is not None and time.time() - LATEST["t"] < 90 and LATEST["t"] >= BRK["end"]
        data = LATEST["data"] if fresh else pull([])
        color = data.get("color") or color
        everyone = data.get("names") or []
    except Exception as e:
        log("break started but the website could not be reached:", e)
        everyone = []
    go = eligible(everyone, "") or everyone
    room = total - intro - outro - 1.2           # the names' share of the pause the show is waiting on
    plan, used = [], 0.0
    for item in go[:min(int(S["max_names"]), int(S.get("per_break") or 6))]:
        t = turn_secs(item)
        if plan and used + t[0] > room + 0.3:
            break
        plan.append((item, t))
        used += t[0]
    CUR.update(kind="flow", note="")
    log("break started with %d name(s) (no fixed timing: intro %.1fs, names %.1fs, closing %.1fs)" % (len(plan), intro, used, outro))
    prefetch([p[0] for p in plan])
    rows, done = {}, []
    t0 = BRK["t0"]
    talk = {"until": 0.0}

    def wait_until(t):
        last = 0.0
        while time.time() < t:
            if talk["until"] and time.time() >= talk["until"]:
                stop_talking()
                talk["until"] = 0.0
            if time.time() - last > 0.5:
                last = time.time()
                if not in_break(master_status()):
                    return False
            time.sleep(0.1)
        return True

    def speak(item):
        if talk["until"]:
            stop_talking()
        talk["until"] = say(item)
        _mark(rows, item, said=True)

    FLOW["on"] = True
    early = {"on": False}
    keep = S["show_for"]
    try:
        music("intro")
        if not wait_until(t0 + intro):
            log("break ended early")
            early["on"] = True
            return done
        music("bed")
        at = t0 + intro
        for item, (turn, pic, say_for, name_secs) in plan:
            if pic:
                if PIC_ON or HELD:
                    clear_pictures()
                if show_picture(item):
                    log("showing the picture of:", who(item))
                    _mark(rows, item, shown=True)
                    speak(item)
                    at += max(3.0, say_for + 1.0)
                    if not wait_until(at):
                        log("break ended early")
                        early["on"] = True
                        return done
                else:
                    pic = False                          # no screen took the picture: the name, said, instead
            if HELD:
                clear_pictures(names_only=True)
            S["show_for"] = max(2.0, name_secs - 0.3)
            if show(item["text"], item_color(item, color), item):
                log("showing:", who(item))
                _mark(rows, item, shown=True)
                if not pic:
                    speak(item)
                if item["id"] not in done:
                    done.append(item["id"])
            else:
                log("no screen took", who(item), "- it will wait for the next break")
                rows.setdefault(item.get("id"), {}).setdefault("voice", "no screen took it")
            at += name_secs
            if not wait_until(at):
                log("break ended early")
                early["on"] = True
                return done
        if PIC_ON or HELD:
            clear_pictures()
        music("bed", stop=True)
        music("outro")
        wait_until(time.time() + outro)
        while in_break(master_status()) and time.time() < t0 + total + 15:   # let the pause finish
            time.sleep(0.2)
        return done
    finally:
        FLOW["on"] = False
        S["show_for"] = keep
        if talk["until"]:
            stop_talking()
        if PIC_ON or HELD:
            clear_pictures()
        music("bed", stop=True)
        if early["on"]:
            music("intro", stop=True)
            music("outro", stop=True)
        out = []
        for item in go[:12]:
            r = rows.get(item.get("id")) or {}
            out.append({"text": item.get("text", ""), "shown": bool(r.get("shown")),
                        "voice": r.get("voice") or ("" if r.get("shown") else "waits for the next break")})
        break_report("flow", out)


# --------------------------------------------------------------- voice ----
def voice_file(item):
    """Local file name for a name's spoken clip, downloading it if needed. None = no voice for this name."""
    url = item.get("audio") if S["voice"] else None
    if not url or not str(url).startswith(("http://", "https://")):
        SAY["why"] = "no voice clip from the website" if S["voice"] and VOICE_ON["site"] else "voice off"
        return None
    base = os.path.basename(urllib.parse.urlparse(url).path)
    if not base.endswith((".mp3", ".wav")) or "/" in base or base.startswith("."):
        SAY["why"] = "the website sent a voice clip that isn't audio"
        return None
    name = VOICE_PREFIX + base
    path = os.path.join(MUSIC, name)
    if os.path.exists(path) and os.path.getsize(path) > 500:
        return name
    try:
        req = urllib.request.Request(url, headers={"User-Agent": UA, "Accept": "audio/mpeg,*/*"})
        with urllib.request.urlopen(req, timeout=10) as r:
            data = r.read(3_000_000)
        if len(data) < 500 or data[:1] == b"<":
            raise RuntimeError("the website sent back a page instead of audio")
        tmp = path + ".part"
        with open(tmp, "wb") as f:
            f.write(data)
        os.replace(tmp, path)
        tidy_voice()
        return name
    except Exception as e:
        log("could not download the spoken name for", who(item), "-", e)
        SAY["why"] = "couldn't download the voice clip (%s)" % str(e)[:80]
        return None


SAY = {"why": "", "n": 0}            # why the last name wasn't said; a counter for the play copies
VOICE_ON = {"site": False}           # the website has spoken names on
PLAY_PREFIX = "fpp-marquee-say-"


def play_copy(name):
    """A copy of a spoken clip under a name FPP hasn't played before. FPP can stay silent when it's asked
    to play the same file again later (the second time a kid's name came round), so every play gets its
    own name. It's a hard link: no extra space, and it's made in an instant. Old ones are tidied away."""
    SAY["n"] += 1
    new = "%s%d-%d-%s" % (PLAY_PREFIX, int(time.time()), SAY["n"], name[len(VOICE_PREFIX):] if name.startswith(VOICE_PREFIX) else name)
    src, dst = os.path.join(MUSIC, name), os.path.join(MUSIC, new)
    try:
        try:
            os.link(src, dst)
        except OSError:
            import shutil
            shutil.copyfile(src, dst)
    except OSError as e:
        log("could not make a fresh copy of the spoken name, playing the saved one -", e)
        return name
    try:
        cut = time.time() - 600
        for f in os.listdir(MUSIC):
            if f.startswith(PLAY_PREFIX) and f != new and os.path.getmtime(os.path.join(MUSIC, f)) < cut:
                os.remove(os.path.join(MUSIC, f))
    except OSError:
        pass
    return new


def tidy_voice():
    """3.19.0: spoken names are deleted 30 days after they were downloaded (and only the newest 300 are kept);
    the play copies and the mixed break music, which also have names in them, go after a day at most."""
    try:
        now = time.time()
        clips = sorted((os.path.getmtime(os.path.join(MUSIC, f)), f) for f in os.listdir(MUSIC) if f.startswith(VOICE_PREFIX))
        old = [f for t, f in clips if now - t > NAME_FILES_DAYS * 86400] + [f for _, f in clips[:-VOICE_KEEP]]
        for f in os.listdir(MUSIC):
            p = os.path.join(MUSIC, f)
            if f.startswith(PLAY_PREFIX) and now - os.path.getmtime(p) > 3600:
                old.append(f)
            elif f.startswith(MIX_PREFIX) and f != MIX.get("file") and now - os.path.getmtime(p) > 86400:
                old.append(f)
            elif f.startswith("fpp-marquee-") and f.endswith(".part") and now - os.path.getmtime(p) > 3600:
                old.append(f)
        for f in set(old):
            try:
                os.remove(os.path.join(MUSIC, f))
            except OSError:
                pass
    except OSError:
        pass


OLD_FILES = {"marquee-break-full.wav": BREAK_FILES["full"], "marquee-break-2.wav": BREAK_FILES["short2"],
             "marquee-break-1.wav": BREAK_FILES["short1"], "marquee-break-intro.wav": PART_FILES["intro"],
             "marquee-break-bed.wav": PART_FILES["bed"], "marquee-break-outro.wav": PART_FILES["outro"]}


def move_old_files():
    """3.19.0, once: the files from older versions get the fpp-marquee- names. The break audio is renamed (and the
    playlists that play it point at the new name); the old spoken names and mixes are deleted (they're made again)."""
    flag = os.path.join(DATA, "moved_files_3.19")
    if os.path.exists(flag):
        return
    moved = {}
    try:
        for f in os.listdir(MUSIC):
            p = os.path.join(MUSIC, f)
            if f in OLD_FILES:
                os.replace(p, os.path.join(MUSIC, OLD_FILES[f]))
                moved[f] = OLD_FILES[f]
            elif f.startswith(("marquee-voice-", "marquee-say-", "marquee-names-mix-")) or f == ".marquee-mix.part":
                os.remove(p)
    except OSError as e:
        log("could not rename the plugin's old files in music (tries again next start):", e)
        return
    if moved:
        for pl in fpp_playlists():
            try:
                d = fpp_playlist(pl)
            except Exception:
                continue
            if not isinstance(d, dict):
                continue
            hit = False
            for part in ("leadIn", "mainPlaylist", "leadOut"):
                for e in d.get(part) or []:
                    if isinstance(e, dict) and e.get("mediaName") in moved:
                        e["mediaName"] = moved[e["mediaName"]]
                        hit = True
            if hit:
                save_playlist(pl, d)
                log("playlist '%s' now plays the renamed break audio" % pl)
    try:
        open(flag, "w").close()
    except OSError:
        pass
    if moved:
        log("renamed the names break audio to start with fpp-marquee- (%d file(s))" % len(moved))


def prefetch(names):
    for item in names[:int(S["max_names"])]:
        voice_file(item)
        picture(item)


# ------------------------------------------------------------ pictures ----
PICS = {}        # name id -> the kid's picture (JPEG bytes), approved on the website (3.14+)
NOPIC = {}       # FPP address -> True when that FPP can't take pictures (older than FPP 10)


def picture(item):
    """The kid's picture for a name, downloaded once; None when there isn't one."""
    url = item.get("photo")
    if not url or not str(url).startswith(("http://", "https://")):
        return None
    k = item.get("id")
    if k in PICS:
        return PICS[k]
    try:
        req = urllib.request.Request(url, headers={"User-Agent": UA, "Accept": "image/jpeg,image/*"})
        with urllib.request.urlopen(req, timeout=10) as r:
            data = r.read(400_000)
        if data[:2] != b"\xff\xd8":
            raise RuntimeError("the website sent back a page instead of a picture")
        PICS[k] = data
        if len(PICS) > 40:
            PICS.pop(next(iter(PICS)))
        return data
    except Exception as e:
        log("could not download the picture for", who(item), "-", e)
        PICS[k] = None
        return None


def fpp_put_image(host, model, data, timeout=4, ctype="image/jpeg"):
    """Put a picture on an overlay model (FPP 10+ scales it to fit). Raises on an error."""
    q = urllib.parse.urlencode({"fmt": "image", "scale": "fit", "autoEnable": "Enabled", "stopEffect": "true"})
    req = urllib.request.Request(host.rstrip("/") + "/api/overlays/model/" + urllib.parse.quote(model) + "/data?" + q,
                                 data=data, method="PUT", headers={"Content-Type": ctype})
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return r.read().decode("utf-8", "replace")


def fpp_put(host, path, body=None, timeout=3):
    req = urllib.request.Request(host.rstrip("/") + path, data=json.dumps(body or {}).encode(), method="PUT",
                                 headers={"Content-Type": "application/json"})
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return r.read().decode("utf-8", "replace")


PIC_ON = set()   # screens (fpp|model) showing a kid's picture right now
HELD = set()     # screens where we keep the overlay on for a name that went up over a picture


def NOPIC_ALL():
    """True when no screen can take pictures (all older than FPP 10)."""
    return bool(S["screens"]) and all(NOPIC.get(sc["fpp"]) for sc in S["screens"])


def show_picture(item):
    """Put a kid's picture up on every screen at the same time; returns how many screens took it.
    Like the names: a screen that doesn't answer is skipped for a minute, and nobody waits on a slow one."""
    import threading
    data = picture(item)
    if not data:
        return 0
    results = []

    def one(sc):
        if DEAD.get(sc["fpp"], 0) > time.time() or NOPIC.get(sc["fpp"]):
            return
        try:
            fpp_put_image(sc["fpp"], sc["model"], data)
            results.append(sc["name"])
            PIC_ON.add((sc["fpp"], sc["model"]))
            DEAD.pop(sc["fpp"], None)
        except urllib.error.HTTPError as e:
            if e.code in (400, 404, 405, 501):
                NOPIC[sc["fpp"]] = True
                log("pictures can't go on", sc["name"], "(", sc["fpp"], "): it needs FPP 10 or newer - showing names only there")
            else:
                log("could not show the picture on", sc["name"], "-", e)
        except Exception as e:
            if DEAD.get(sc["fpp"], 0) <= time.time():
                log("could not reach", sc["name"], "(", sc["fpp"], ") - skipping it for a minute")
            DEAD[sc["fpp"]] = time.time() + 60
    threads = [threading.Thread(target=one, args=(sc,), daemon=True) for sc in S["screens"]]
    for t in threads:
        t.start()
    t0, first = time.time(), 0.0
    while any(t.is_alive() for t in threads) and time.time() - t0 < 4:
        if results and not first:
            first = time.time()
        if first and time.time() - first > 0.3:     # a screen has it: don't hold the break for a silent one
            break
        time.sleep(0.02)
    return len(results)


def clear_pictures(names_only=False):
    """Hand the screens back to normal after a picture or a name that went up over one: blank the
    overlay, then switch it off. Blank first, so the next name never flashes the old picture while
    FPP draws it. A short wait after, because FPP drops any effect a moment after a blank."""
    hit = False
    for host, model in list(HELD if names_only else (PIC_ON | HELD)):
        m = "/api/overlays/model/" + urllib.parse.quote(model)
        try:
            fpp_put(host, m + "/fill", {"RGB": [0, 0, 0]})
        except Exception as e:
            log("could not blank the picture on", model, "-", e)
        try:
            fpp_put(host, m + "/state", {"State": 0})
        except Exception as e:
            log("could not switch off the picture on", model, "-", e)
        PIC_ON.discard((host, model))
        HELD.discard((host, model))
        hit = True
    if hit:
        time.sleep(0.15)


def say(item):
    """Start the spoken name (and the talking faces). Returns when to stop the faces, or 0."""
    SAY["why"] = ""
    name = voice_file(item)
    if not name:
        SAY["last"] = "" if SAY["why"] == "voice off" else "not said: " + (SAY["why"] or "no voice clip")
        if SAY["why"] not in ("voice off", ""):
            log("not saying %s - %s" % (who(item), SAY["why"]))
        return 0
    play = play_copy(name)
    try:
        # its own stream slot, so the break's music (slot 1) keeps playing underneath
        fpp_command(MASTER, "Play Media", [play, 1, int(S["voice_volume"]), int(S["voice_slot"])])
    except Exception as e:
        log("could not play the spoken name:", e)
        SAY["last"] = "not said: FPP didn't take the play command (%s)" % str(e)[:80]
        return 0
    SAY["last"] = "said"
    log("saying:", who(item))
    return start_talking(item)


def start_talking(item):
    """Start the talking faces (the website's talking faces effect). Returns when to stop them, or 0."""
    effs = talk_effects()
    if not effs:
        if not LAST.get("no_talk"):
            log("no talking faces effect set on the website (Names in Lights, Voice), so the faces stay still")
            LAST["no_talk"] = True
        return 0
    LAST["no_talk"] = False
    started = 0
    eseqs = effect_files()
    for eff in effs:
        try:
            if eff in eseqs or eseqs is None:
                # 3.17.5: an .eseq (FPP -> Effects, exported from xLights) plays with "Effect Start", on the
                # channels of the model it was exported from ("FSEQ Effect Start" only plays .fseq sequences)
                fpp_command(MASTER, "Effect Start", [eff, "0", "true", "false"])
            else:
                fpp_command(MASTER, "FSEQ Effect Start", [eff, "true", "false"])   # an .fseq in Sequences
            started += 1
        except Exception as e:
            log("could not start the talking effect '%s':" % eff, e)
    if not started:
        return 0
    try:
        length = float(item.get("say_for") or 2.0)
    except (TypeError, ValueError):
        length = 2.0
    return time.time() + max(0.5, min(8.0, length))


def talk_effects():
    """The talking faces effect name(s) from the settings file (commas allowed)."""
    return [e.strip()[:-5] if e.strip().lower().endswith(".eseq") else e.strip()
            for e in str(S["talk_effect"] or "").split(",") if e.strip()]


_EFFS = {"t": 0.0, "list": None}


def effect_files():
    """The .eseq effects on this FPP (names without .eseq), looked up every few minutes; None if FPP didn't say."""
    if time.time() - _EFFS["t"] > 300 or _EFFS["list"] is None:
        try:
            got = fpp_get(MASTER, "/api/effects", timeout=3) or []
            _EFFS["list"] = {str(e)[:-5] if str(e).lower().endswith(".eseq") else str(e) for e in got}
        except Exception:
            _EFFS["list"] = None
        _EFFS["t"] = time.time()
    return _EFFS["list"]


def stop_talking():
    for eff in talk_effects():
        try:
            fpp_command(MASTER, "Effect Stop", [eff])   # stops an .eseq or an .fseq effect alike
        except Exception as e:
            log("could not stop the talking effect:", e)


# ------------------------------------------------------------- screens ----
_info = {}


def screen_info(sc):
    """Overlay model size and a bold font for one screen (cached)."""
    k = sc["fpp"] + "|" + sc["model"]
    if k in _info:
        return _info[k]
    try:
        m = fpp_get(sc["fpp"], "/api/overlays/model/" + urllib.parse.quote(sc["model"]), timeout=2)
    except urllib.error.HTTPError as e:
        if e.code == 404:
            raise RuntimeError("no overlay model named '%s' on %s" % (sc["model"], sc["fpp"]))
        raise RuntimeError("FPP at %s answered %s" % (sc["fpp"], e.code))
    except (urllib.error.URLError, OSError) as e:
        raise RuntimeError("could not reach the FPP at %s (is it on, and is the address right?)" % sc["fpp"])
    if not m or not m.get("width"):
        raise RuntimeError("no overlay model named '%s' on %s" % (sc["model"], sc["fpp"]))
    font = S["font"]
    if not font:
        try:
            fonts = fpp_get(sc["fpp"], "/api/overlays/fonts") or []
        except Exception:
            fonts = []
        for want in ("DejaVuSans-Bold", "DejaVu-Sans-Bold", "Helvetica-Bold", "Arial-Bold",
                     "FreeSans-Bold", "LiberationSans-Bold"):
            if want in fonts:
                font = want
                break
        if not font:
            bold = [f for f in fonts if "bold" in f.lower()]
            font = bold[0] if bold else (fonts[0] if fonts else "")
    _info[k] = (int(m["width"]), int(m["height"]), font)
    return _info[k]


def layout(text, width, height, one_line=False, cap=100, grow=1.0):
    """Break after the comma (the name gets its own line), pick the biggest size that fits.
    one_line: one line is also a choice (still text on a pixel matrix), and text with no comma
    can go on two lines, split where the two lines come out most even."""
    text = " ".join(text.split())
    if ", " in text:
        a, b = text.split(", ", 1)
        a += ","
        wa, wb = a.split(" "), b.split(" ")
        options = [[a, b]]
        options += [[" ".join(wa[:i]), " ".join(wa[i:]), b] for i in range(1, len(wa))]
        options += [[a, " ".join(wb[:i]), " ".join(wb[i:])] for i in range(1, len(wb))]
    else:
        w = text.split(" ")
        options = [[text]]
        if one_line and len(w) > 1:
            options += [[" ".join(w[:i]), " ".join(w[i:])] for i in range(1, len(w))]
    if one_line and [text] not in options:
        options.append([text])
    best = None
    for lines in options:
        longest = max(len(l) for l in lines)
        tall = 1.0 if (one_line and len(lines) == 1) else 1.25 * len(lines)   # room between lines
        cw = 0.72 if one_line else 0.68     # a capital letter in a bold font is about 0.7 of the size wide
        mw, mh = min(0.95, float(S["max_width"]) * grow), min(0.95, float(S["max_height"]) * grow)   # grow: the screen's Text size fine-tune
        size = min(cap, int(mw * width / (cw * longest)), int(mh * height / tall))
        key = (size, -len(lines), -longest)
        if best is None or key > best[0]:
            best = (key, (max(4, size), lines))
    return best[1]


SIZES = {"s": 0.45, "m": 0.6, "l": 0.8, "xl": 0.95}       # text height as a part of the screen's height
READ = {"slow": 5.0, "normal": 6.5, "fast": 8.0}         # letters a second people read comfortably as a name scrolls by
CW = 0.7                                                  # a bold capital letter is about 0.7 of the font size wide
STILL_SECS = 2.2                                          # still text: the least time to read the whole message


def still_text(text, width, height, cap):
    """Still text: one line, or two or three centered lines (the name on its own line after the comma),
    whichever lets the letters be biggest, never bigger than cap. Returns (size, text)."""
    one = " ".join(text.split())
    if " " not in one:
        return max(4, min(cap, int(width * 0.95 / (CW * max(1, len(one)))), int(height * 0.95))), one
    keep = S["max_width"], S["max_height"]
    S["max_width"], S["max_height"] = 0.95, 0.95
    try:
        size, lines = layout(one, width, height, one_line=True, cap=cap)
    finally:
        S["max_width"], S["max_height"] = keep
    return size, "\n".join(lines)   # a real line break: FPP 9 and 10 both draw it


def text_plan(text, width, height, sc=None, room=None):
    """How one name goes up on one screen. Returns (size, position, pixels per second, text, seconds it needs).
    Each screen's Text / Size / Scroll speed come from the website (Your screens).
    Automatic on a pixel matrix (256 pixels tall or less): still text on one to three lines when the
    letters come out big enough to read (8 pixels and a fifth of the screen's height or more), otherwise
    one big line that scrolls at a speed people can read. TVs and projectors: still text.
    room: the seconds this name has in a timed break. A scrolling name only goes faster than reading
    speed when it has to, to get across in its turn."""
    sc = sc or {}
    style = sc.get("style") or str(S.get("scroll") or "auto").replace("always", "scroll").replace("never", "still")
    size_k, speed_k = sc.get("size") or "auto", sc.get("speed") or "normal"
    k = max(0.5, min(2.0, float(sc.get("scale") or 100) / 100.0))   # Text size fine-tune: smaller or bigger than the size picked
    if size_k == "custom":
        k = 1.0                                          # a custom font size is used as typed
    small = height <= 256    # a pixel matrix, even a big one (3.17: was 64; bigger matrices got TV-sized text)
    one = " ".join(text.split())
    if size_k == "auto" and not small and style != "scroll":
        size, lines = layout(text, width, height, cap=int(100 * k), grow=k)   # TVs and big matrices: the comfortable look, name on its own line
        return size, "Center", 0, "\n".join(lines), STILL_SECS
    if style == "auto" and not small:
        style = "still"                                  # TVs only scroll when you pick Scrolling
    px = int(sc.get("px") or 0) if size_k == "custom" else 0
    frac = (px / float(height)) if px else SIZES.get(size_k, 0.8 if small else 0.6)
    big = max(4, px) if px else max(6, min(int(200 * k), int(height * frac * k)))
    if not px and small and width < 2 * height:
        # 3.17.1: a squarish or tall matrix (60x60, 66x88): letters sized from the height alone were so wide
        # that only about two fit across, too few to read a name going by. Keep at least 4 letters on the screen.
        big = max(6, min(big, int(width / (CW * 4) * k)))
    if style in ("still", "auto"):
        size, txt = still_text(text, width, height, big)
        if style == "still" or size >= max(8, int(0.2 * height)):
            return size, "Center", 0, txt, STILL_SECS
    dist = width + CW * big * len(one)                   # the whole message, from coming in to gone
    pps = READ.get(speed_k, READ["normal"]) * CW * big
    if room:
        pps = max(pps, dist / max(1.5, room))
    return big, "R2L", max(10, int(round(pps))), one, round(dist / pps + 0.3, 2)


def turn_room():
    """Seconds a name has on the screens: its turn in a timed break (less a breath), a live-mode turn,
    or None in a break that gives each name the time it needs."""
    if FLOW["on"]:
        return None
    if live():
        return max(2.0, float(S["show_for"])) + 0.8
    return max(2.0, float(S["slot"]) - 0.4)


def say_secs(item):
    """How long Santa talks for this name (0 when spoken names are off). A long name with a long message,
    or Santa answering a "Hi Santa!", can run past one kid's turn in the break."""
    if not S["voice"] or not item.get("audio"):
        return 0.0
    try:
        return max(0.5, min(8.0, float(item.get("say_for") or 2.0)))
    except (TypeError, ValueError):
        return 2.0


def need_secs(text):
    """How long a message needs on the screens to be read, on the slowest of them."""
    need = STILL_SECS
    for sc in S["screens"]:
        try:
            w, h, _ = screen_info(sc)
            need = max(need, text_plan(text, w, h, sc)[4])
        except Exception:
            pass
    return need


DEAD = {}      # FPP address -> until when it's skipped (it didn't answer: switched off, unplugged)


def item_color(item, color):
    """3.18.13: the color the kid picked for their name on the website, else the show's names color."""
    c = str((item or {}).get("color") or "")
    return c.upper() if re.match(r"^#[0-9A-Fa-f]{6}$", c) else color


CARDS = {}   # (name id, width, height) -> the name card PNG from the website (None = couldn't get one)


def card(item, w, h, timeout=6):
    """3.18.14: the kid's name card for one screen size - their message with the little picture they picked,
    drawn by the website to fit (picture on top for square and tall screens, on both sides for wide ones)."""
    if not item or not item.get("pic") or not item.get("id"):
        return None
    k = (item["id"], int(w), int(h))
    if k in CARDS:
        return CARDS[k]
    body = urllib.parse.urlencode({"key": str(S["key"]), "id": item["id"], "w": int(w), "h": int(h)}).encode()
    data = None
    try:
        req = urllib.request.Request(site_url("rr_name_card"), data=body,
                                     headers={"User-Agent": UA, "Accept": "image/png", "X-Marquee-Key": str(S["key"])})
        with urllib.request.urlopen(req, timeout=timeout) as r:
            data = r.read(2_000_000)
        if data[:8] != b"\x89PNG\r\n\x1a\n":
            data = None
    except Exception as e:
        log("could not get the picture card for", who(item), "-", e)
    CARDS[k] = data
    if len(CARDS) > 120:
        CARDS.pop(next(iter(CARDS)))
    return data


def card_ok(sc, h):
    """Kids' pictures go on this screen: turned on for it, tall enough to read, and FPP 10+ for pictures."""
    return sc.get("pics", "on") != "off" and h >= 16 and not NOPIC.get(sc["fpp"])


def prefetch_cards(names):
    """Fetch the name cards for the waiting names ahead of time, so a picture never makes a name late."""
    for item in (names or [])[:12]:
        if not item.get("pic"):
            continue
        for sc in S["screens"]:
            try:
                w, h, _ = screen_info(sc)
            except Exception:
                continue
            if card_ok(sc, h):
                card(item, w, h)


def show(text, color, item=None):
    """Put one name up on every screen at the same time; returns how many screens took it.
    A screen whose FPP doesn't answer is skipped for a minute, so one switched-off TV never
    holds up the names (or the voice) on the others."""
    import threading
    results = []

    def one(sc):
        if DEAD.get(sc["fpp"], 0) > time.time():
            return
        try:
            w, h, font = screen_info(sc)
            key = (sc["fpp"], sc["model"])
            # 3.18.14: a name with a picture goes up as its card (made ahead of time; a short wait at most)
            if item and item.get("pic") and card_ok(sc, h):
                data = card(item, w, h, timeout=1.5)
                if data:
                    try:
                        fpp_put_image(sc["fpp"], sc["model"], data, ctype="image/png")
                        HELD.discard(key)
                        PIC_ON.add(key)
                        results.append(sc["name"])
                        DEAD.pop(sc["fpp"], None)
                        return
                    except urllib.error.HTTPError as e:
                        if e.code in (400, 404, 405, 501):
                            NOPIC[sc["fpp"]] = True
                            log("pictures can't go on", sc["name"], "(", sc["fpp"], "): it needs FPP 10 or newer - showing names only there")
            room = turn_room()
            size, pos, pps, txt, need = text_plan(text, w, h, sc, room)
            dur = need if pps else (min(float(S["show_for"]), room) if room else float(S["show_for"]))
            # 3.18.10: "Behind the name: Black" covers the whole screen while a name is up, so a names sequence
            # can't show through around the letters (with a sequence playing, see-through text can flicker)
            black = sc.get("bg") == "black"
            args = [sc["model"], "Enabled" if black else "Transparent", "Text", color, font, size, "true", pos, pps, round(dur, 2), txt]
            fpp_command(sc["fpp"], "Overlay Model Effect", args, timeout=2)
            if key in PIC_ON:
                # The picture is still up and the overlay stays on: the name replaces it straight away,
                # with no off-and-on in between (that was the flicker). Then see-through like any name.
                # FPP won't switch it off by itself this time, so clear_pictures() does after the turn.
                try:
                    fpp_put(sc["fpp"], "/api/overlays/model/" + urllib.parse.quote(sc["model"]) + "/state", {"State": 1 if black else 2})
                except Exception as e:
                    log("could not make the name see-through on", sc["name"], "-", e)
                PIC_ON.discard(key)
                HELD.add(key)
            results.append(sc["name"])
            DEAD.pop(sc["fpp"], None)
        except Exception as e:
            if isinstance(e, (urllib.error.URLError, OSError, socket.timeout)) and not isinstance(e, urllib.error.HTTPError) \
                    or "could not reach" in str(e):
                if DEAD.get(sc["fpp"], 0) <= time.time():
                    log("could not reach", sc["name"], "(", sc["fpp"], ") - skipping it for a minute")
                DEAD[sc["fpp"]] = time.time() + 60
            else:
                log("could not show on", sc["name"], "(", sc["fpp"], ") -", e)
            _info.pop(sc["fpp"] + "|" + sc["model"], None)
    threads = [threading.Thread(target=one, args=(sc,), daemon=True) for sc in S["screens"]]
    for t in threads:
        t.start()
    t0, first = time.time(), 0.0
    while any(t.is_alive() for t in threads) and time.time() - t0 < 4:
        if results and not first:
            first = time.time()
        if first and time.time() - first > 0.3:   # a screen has it: don't keep the voice waiting on a silent one
            break
        time.sleep(0.02)
    return len(results)


# --------------------------------------------------------------- break ----
BRK = {"t0": 0.0, "end": 0.0, "len": 0.0, "el": 0.0}


def bg_pull(done, st):
    """Check in with the website in the background, and download the waiting names' voices, so the
    FPP keeps watching the show (and catches the start of a names break) however slow the website is."""
    if BG["thread"] is not None:
        return False

    def run():
        try:
            d = pull(done, st) or {}
            if d.get("names") and not live():
                prefetch(d["names"])
            if d.get("names"):
                prefetch_cards(d["names"])          # 3.18.14: the kids' picture cards
            BG["result"] = d
        except Exception as e:
            BG["error"] = e
    BG.update(result=None, error=None, done=list(done), started=time.time())
    BG["thread"] = threading.Thread(target=run, daemon=True)
    BG["thread"].start()
    return True


def bg_take():
    """The finished background check-in's answer, or None while it's still going. A failed one hands back
    the shown names it was reporting; an answer from before the last break ended is stale and dropped."""
    t = BG["thread"]
    if t is None or t.is_alive():
        return None
    BG["thread"] = None
    if BG["error"] is not None:
        log("problem checking in with the website:", BG["error"], "- trying again shortly")
        return {"_failed": BG["done"]}
    if BG["started"] < BRK["end"]:
        return {}
    return BG["result"] or {}


def run_break(color):
    """Called when the break starts: fetch names, show them on the break's clock."""
    BRK["t0"] = time.time()
    BRK["len"], BRK["el"] = 0.0, 0.0
    keep = (S["names_start"], S["slot"], S["show_for"])
    try:
        return _run_break(color)
    finally:
        S["names_start"], S["slot"], S["show_for"] = keep


def ping_break_started():
    """3.17.3: tell the website the names break just started, so the phones that asked buzz now, before the
    first name goes up (the next regular check-in can come after the names are already up). In the background:
    the break never waits on the internet. Only what FPP is doing is sent, nothing else that a check-in carries."""
    import threading

    def go():
        try:
            st = master_status()
            info = {"status": status_name(st), "playlist": playlist_name(st), "sequence": st.get("current_sequence", ""),
                    "played": SONGS["played"], "every": int(S.get("every") or 1), "queued": bool(QUEUED["on"]),
                    "in_break": bool(in_break(st)),
                # 3.17.6: names that fit in one break (the last one), so the website buzzes only the kids going up
                "spots": int(LAST.get("spots") or 0)}
            site_post("rr_names_pull", {"ping": "1", "fpp": json.dumps(info)})
        except Exception as e:
            log("could not tell the website the names break started:", e)
    threading.Thread(target=go, daemon=True).start()


def _run_break(color):
    ping_break_started()
    if flow_ready() and playlist_name(master_status()) == S["break_playlist"]:
        return _run_flow(color)
    st0 = master_status()
    if MIX["pl"] and playlist_name(st0) == MIX["pl"] and time.time() - MIX["t"] < 1800:
        # 3.18: this break plays the file with the names mixed in: the same names, at the same times
        S["names_start"], S["slot"] = MIX["start"], MIX["slot"]
        S["show_for"] = max(2.0, S["slot"] - 0.6)
        QUIET["until"] = MIX["until"]
        names, slots = MIX["names"], MIX["slots"]
        LAST["spots"] = slots
        BRK["len"] = break_length(st0)
        CUR.update(kind="timed (names in the break music)", note="")
        log("break started with %d name(s), %d slot(s) - names in the break music" % (len(names), slots))
        try:
            shown = _show_names(names, slots, MIX.get("color") or color)
        finally:
            MIX["pl"] = ""
        # 3.18.9: say when the break stopped, if it was before its end (a name cut off at the end of a break)
        ran, length = BRK["el"], BRK["len"]
        if length and ran and ran < length - 2.0:
            log("the names break stopped %.1fs in, %.1fs before its end (it runs %.1fs) - now playing: '%s'"
                % (ran, length - ran, length, playlist_name(master_status()) or "nothing"))
        for i in shown:
            SKIPS.pop(i, None)
        return shown
    try:
        fresh = LATEST["data"] is not None and time.time() - LATEST["t"] < 90 and LATEST["t"] >= BRK["end"]
        data = LATEST["data"] if fresh else pull([])      # the names we already have: no waiting on the internet
        st = master_status()
        theme = current_theme(st)
        everyone = data.get("names") or []
        if theme:                                   # a themed sequence: its own timing, up to 6 names
            t = THEMES[theme]
            S["names_start"] = float(t.get("start") or S["names_start"])
            S["slot"] = float(t.get("slot") or S["slot"])
            S["show_for"] = max(2.0, S["slot"] - 0.6)
            slots = int(S["max_names"])
        else:
            slots = slots_for(st)
        per = int(S.get("per_break") or 6)
        if per < 6 and not own_window()[1]:
            # fewer names per break: the same stretch of the break, shared by fewer names, so each is up longer
            turns = max(1, int(round(slots * per / 6.0)))
            short = [n for n, name in short_playlists().items() if name == playlist_name(st)]
            if not theme and short:
                # a short break is made for 1 or 2 names: each goes up once and gets the whole stretch,
                # so a scrolling name moves as slowly as it can (and with 2 names, both are said)
                turns = min(slots, short[0])
            S["slot"] = float(S["slot"]) * slots / turns
            S["show_for"] = max(2.0, S["slot"] - 0.6)
            slots = turns
        cands = (eligible(everyone, theme) or everyone)[:min(int(S["max_names"]), slots)]
        if cands:
            # a name that needs longer to read than its turn (a long message scrolling on a small matrix):
            # fewer, longer turns in the same stretch of the break, instead of rushing it across
            # 3.17.7: and long enough for Santa to finish saying it before the next name starts
            need = max(max(need_secs(n.get("text", "")) + 0.4 for n in cands), max(say_secs(n) for n in cands) + 0.6)
            window = slots * float(S["slot"])
            if need > float(S["slot"]) + 0.05:
                fit = max(1, int(window // need))
                while fit < min(slots, len(cands)) and window / (fit + 1) >= 0.8 * need:
                    fit += 1                    # a little quicker than reading speed keeps one more kid in this break
                if fit < slots:
                    log("giving each name more time (to be read and said): %d turn(s) of %.1fs instead of %d of %.1fs"
                        % (fit, window / fit, slots, float(S["slot"])))
                    S["slot"] = window / fit
                    S["show_for"] = max(2.0, S["slot"] - 0.6)
                    slots = fit
        names = cands[:slots]
        LAST["spots"] = slots
        color = data.get("color") or color
        CUR.update(kind=("theme: %s" % THEMES[theme].get("name", theme)) if theme else "timed", note="")
    except Exception as e:
        log("break started but the website could not be reached:", e)
        return []
    log("break started%s with %d name(s), %d slot(s)" % ((" (theme: %s)" % THEMES[theme].get("name", theme)) if theme else "", len(names), slots))
    shown = _show_names(names, slots, color)
    # names that waited through this break go up in the next one, whatever theme it is
    for n in everyone:
        if n.get("id") not in shown:
            SKIPS[n.get("id")] = SKIPS.get(n.get("id"), 0) + 1
    for i in shown:
        SKIPS.pop(i, None)
    if len(SKIPS) > 500:
        SKIPS.clear()
    return shown


def _show_names(names, slots, color):
    rows = {}
    try:
        return _show_turns(names, slots, color, rows)
    finally:
        out = []
        for item in names:
            r = rows.get(item.get("id")) or {}
            out.append({"text": item.get("text", ""), "shown": bool(r.get("shown")),
                        "voice": r.get("voice") or ("" if r.get("shown") else "waits for the next break")})
        break_report(CUR["kind"] or "timed", out, CUR.get("note", ""))


def _mark(rows, item, shown=None, said=False):
    r = rows.setdefault(item.get("id"), {})
    if shown:
        r["shown"] = True
    if said and r.get("voice") != "said":
        r["voice"] = SAY.get("last") or ""


CUR = {"kind": "", "note": ""}       # the break running now, for its report


def plan_turns(names, slots, outro_at):
    """The turns of a timed names break: [("pic"|"name", kid)], and how many are first turns."""
    # A kid with a picture gets two turns: the picture (while the name is said), then the name.
    # Only whole kids that fit; the rest go up in the next break. Spare slots go round the names again.
    turns = []
    for item in names:
        need = 2 if picture(item) else 1
        if len(turns) + need > slots:
            break
        if turns and float(S["names_start"]) + len(turns) * float(S["slot"]) + 2.0 > outro_at:
            break                                    # a new kid isn't said over Santa: next break
        if need == 2:
            turns.append(("pic", item))
        turns.append(("name", item))
    first = len(turns)
    # 3.18.19: go round again only in whole rounds, so every kid goes up the same number of times
    # (3 kids in 8 spots was A B C A B C A B: A and B twice as often as C at the end). The spare spots
    # are shared out by even_turns: each turn gets a little longer instead.
    if S.get("repeat_names", True) and turns:
        turns = turns * max(1, slots // first)
    return turns, first


def even_turns(turns, slots):
    """3.18.19: whole rounds that don't use every spot: the turns share the spare time, so the names fill the
    same stretch of the break (Santa's closing still starts where it did)."""
    if S.get("repeat_names", True) and turns and len(turns) < slots:
        S["slot"] = float(S["slot"]) * slots / len(turns)
        S["show_for"] = max(2.0, S["slot"] - 0.6)


def even_says(says, kids):
    """3.18.19: nobody is said more times than anyone else in a break: going round again, a name that Santa
    couldn't fit for one kid isn't said for the others either. says = {turn: (kid, ...)}."""
    n = {}
    for k in sorted(says):
        n.setdefault(says[k][0].get("id"), []).append(k)
    if not n:
        return says
    most = max(1, min(len(n.get(i, [])) for i in kids))
    out = dict(says)
    for i, ks in n.items():
        for k in ks[most:]:
            out.pop(k, None)
    return out


def _show_turns(names, slots, color, rows):
    prefetch(names)
    done = []
    talk_until = 0
    voice_until = 0.0                                  # when the name being said right now ends
    outro_at = float(S["names_start"]) + slots * float(S["slot"])    # the break audio's outro starts about here
    if QUIET["until"]:
        # extra spots the break has room for are shown, but not said: Santa's own outro is talking by then
        outro_at = min(outro_at, QUIET["until"])
    QUIET["until"] = 0.0
    mixed = bool(MIX["pl"]) and MIX["names"] is names
    if mixed:
        turns, first = MIX["turns"], MIX["first"]
    else:
        turns, first = plan_turns(names, slots, outro_at)
        even_turns(turns, slots)
    kids = {it["id"] for _, it in turns}
    says_n = {}                                      # 3.18.19: times each kid was said: going round again, nobody gets ahead

    def ahead(iid):
        return says_n.get(iid, 0) > min(says_n.get(i, 0) for i in kids)
    said = set()                                     # (turn, kid) where the name was said with the picture
    owed = set()                                     # 3.17.7: kids not said yet because Santa was still talking

    def wait_for_santa(say_for, el):
        """3.17.7: Santa is still saying the last name: wait for him to finish (the name is already up), as long
        as this one still ends before the outro. False = no time left: it's said on the kid's next turn."""
        left = voice_until - time.time()
        if left <= 0:
            return True
        if el + left + say_for > outro_at - 0.3:
            return False
        time.sleep(left + 0.15)
        return True
    for k in range(len(turns)):
        kind, item = turns[k]
        at = float(S["names_start"]) + k * float(S["slot"])
        while True:
            if talk_until and time.time() >= talk_until:
                stop_talking()
                talk_until = 0
            st = master_status()
            if not in_break(st):
                log("break ended early")
                if talk_until:
                    stop_talking()
                if PIC_ON or HELD:
                    clear_pictures()
                return done
            el = elapsed(st)
            if el <= 0.05 and time.time() - BRK["t0"] > 0.5:
                el = time.time() - BRK["t0"] + 0.5   # no clock from FPP (a pause in the playlist): count it ourselves
            if el >= at:
                break
            time.sleep(0.1)
        late = el - at
        if late > 0.5 * float(S["slot"]) and k + 1 < len(turns) and not mixed:
            # running late (a slow website, a spoken name still downloading): skip this turn rather than
            # putting two names up at once and talking over the announcer; the name comes round again
            log("running %.1fs late - skipping turn %d" % (late, k + 1))
            continue
        repeat = k >= first and item["id"] in done   # a kid whose first turn was skipped (running late) is said on the next one
        if mixed:
            # 3.18: the names are in the break's music: put each up on its turn, and move the faces while
            # Santa says it (at the time it was mixed in)
            if kind == "pic":
                if PIC_ON or HELD:
                    clear_pictures()
                if show_picture(item):
                    log("showing the picture of:", who(item))
                elif show(item["text"], item_color(item, color), item):
                    log("showing:", who(item))
                else:
                    continue
            else:
                if HELD:
                    clear_pictures(names_only=True)
                if not show(item["text"], item_color(item, color), item):
                    log("no screen took", who(item), "- it will wait for the next break")
                    rows.setdefault(item.get("id"), {}).setdefault("voice", "no screen took it")
                    continue
                log("showing:", who(item))
            _mark(rows, item, shown=True)
            if k in MIX["says"]:
                sat = MIX["says"][k][3]
                while True:
                    st = master_status()
                    if not in_break(st) or elapsed(st) >= sat - 0.05:
                        break
                    time.sleep(0.05)
                if talk_until:
                    stop_talking()
                talk_until = start_talking(item)
                SAY["last"] = "said (in the break music)"
                log("saying (in the break music):", who(item))
                _mark(rows, item, said=True)
            if item["id"] not in done:
                done.append(item["id"])
            continue
        if kind == "pic":
            if PIC_ON or HELD:
                clear_pictures()                         # the last name or picture comes down first
            if show_picture(item):
                log("showing the picture of:", who(item))
            elif show(item["text"], item_color(item, color), item):              # no screen took the picture (an older FPP): the name now instead
                log("showing:", who(item))
            else:
                continue
            _mark(rows, item, shown=True)
            try:
                say_for = max(0.5, min(8.0, float(item.get("say_for") or 2.0)))
            except (TypeError, ValueError):
                say_for = 2.0
            # the name is said while the picture is up; going round again, only when Santa has finished
            # the last one and it ends before the outro (same as a name on its own)
            if not repeat or item["id"] in owed or (S["say_every_time"] and not ahead(item["id"]) and time.time() >= voice_until and el + say_for <= outro_at - 0.3):
                if not wait_for_santa(say_for, el):
                    owed.add(item["id"])
                else:
                    owed.discard(item["id"])
                    if talk_until:
                        stop_talking()
                    talk_until = say(item)
                    voice_until = time.time() + say_for
                    says_n[item["id"]] = says_n.get(item["id"], 0) + 1
                    _mark(rows, item, said=True)
            said.add((k, item["id"]))
            if item["id"] not in done:
                done.append(item["id"])
            continue
        if HELD:
            clear_pictures(names_only=True)              # a name we kept on over a picture comes down first
        if show(item["text"], item_color(item, color), item):
            log("showing:", who(item))
            _mark(rows, item, shown=True)
            try:
                say_for = max(0.5, min(8.0, float(item.get("say_for") or 2.0)))
            except (TypeError, ValueError):
                say_for = 2.0
            # a name going round again is only said when Santa has finished the last one and it ends before the outro
            if (k - 1, item["id"]) in said:
                pass                                     # just said with its picture
            elif repeat and item["id"] not in owed and (time.time() < voice_until or el + say_for > outro_at - 0.3 or ahead(item["id"])):
                pass
            elif S["say_every_time"] or not repeat or item["id"] in owed:
                # never over Santa: a long name (or Santa answering a "Hi Santa!") can still be playing
                if not wait_for_santa(say_for, el):
                    owed.add(item["id"])
                    log("not saying %s yet - Santa is still talking; it's said on its next turn" % who(item))
                else:
                    owed.discard(item["id"])
                    if talk_until:
                        stop_talking()
                    talk_until = say(item)
                    voice_until = time.time() + say_for
                    says_n[item["id"]] = says_n.get(item["id"], 0) + 1
                    _mark(rows, item, said=True)
            if item["id"] not in done:
                done.append(item["id"])
        else:
            log("no screen took", who(item), "- it will wait for the next break")
            rows.setdefault(item.get("id"), {}).setdefault("voice", "no screen took it")
    if PIC_ON or HELD:
        # the last one stays up for its whole turn, then comes down (FPP won't switch it off by itself)
        end_at = float(S["names_start"]) + len(turns) * float(S["slot"]) - 0.4
        t0 = time.time()
        while time.time() - t0 < float(S["slot"]) + 1:
            st = master_status()
            if not in_break(st):
                break
            el = elapsed(st)
            if el <= 0.05:
                el = time.time() - BRK["t0"] + 0.5
            if el >= end_at:
                break
            time.sleep(0.1)
        clear_pictures()
    while True:                            # let the break finish
        st = master_status()
        if not in_break(st):
            break
        BRK["el"] = max(BRK["el"], elapsed(st))
        if talk_until and time.time() >= talk_until:
            stop_talking()
            talk_until = 0
        time.sleep(0.2)
    if talk_until:
        stop_talking()
    return done


# ---------------------------------------------------------------- live ----
def show_live(names, color):
    """Live mode: put the waiting names up one after another while the show plays. No voice:
    it would talk over the music. Returns the ids shown."""
    keep = S["show_for"]
    S["show_for"] = float(MODE["show_for"] or S["live_show_for"])
    done = []
    try:
        for item in names[:int(S["max_names"])]:
            if status_name(master_status()) != "playing":
                break                                  # show stopped: the rest wait for it to start again
            if picture(item) and show_picture(item):
                log("showing the picture of (during the song):", who(item))
                time.sleep(S["show_for"])
            if show(item["text"], item_color(item, color), item):              # straight over the picture, no flicker
                log("showing (during the song):", who(item))
                done.append(item["id"])
                time.sleep(S["show_for"] + 1.0)
                clear_pictures()                       # a name kept on over a picture comes down now
            else:
                clear_pictures()
                log("no screen took", who(item), "- trying again shortly")
                break
    finally:
        S["show_for"] = keep
        if PIC_ON or HELD:
            clear_pictures()
    return done


# --------------------------------------------------------------- check ----
def run_checks(problems=None):
    """Every setup check, as a list of {ok, what, msg}. Used by --check and sent to the website at start."""
    out = []
    add = lambda ok, what, msg: out.append({"ok": bool(ok), "what": what, "msg": msg})
    for p in (problems or []):
        add(False, "settings", p)
    site_ok = False
    site_voice = False
    try:
        d = pull([])
        site_ok = True
        site_voice = bool(d.get("voice"))
        add(True, "website", "website and private key work (%d name(s) waiting)" % len(d.get("names") or []))
        bst = break_state()
        if d.get("break"):
            ok = str(bst.get("v")) == str(d["break"].get("v"))
            add(ok, "break", ("names break audio from the website is set up (built %s)" % bst.get("t", "")) if ok
                else "names break audio from the website isn't on this FPP yet (see the log)")
            if ok and flow_ready(bst):
                add(True, "break", "names break with no fixed timing: each name is up for as long as it needs, then the closing")
            elif ok and bst.get("simple") and not d["break"].get("intro"):
                add(True, "break", "tip: build the names break audio again on your website and each name gets the time it needs (no fixed timing)")
    except urllib.error.HTTPError as e:
        add(False, "website", "the private key is wrong - download marquee_names.json again" if e.code == 403 else "website answered %s %s" % (e.code, e.reason))
    except Exception as e:
        add(False, "website", "could not reach the website: %s" % e)
    if not S["screens"]:
        add(False, "screen", "no screens set yet: add them on your website (Marquee -> Settings -> Names in Lights -> Your screens)")
    st = master_status()
    if st:
        sn = status_name(st) or "?"
        if sn in ("playing", "paused"):
            add(True, "fpp", "FPP status: %s" % sn)
        else:   # FPP 10 says "playing media" when only audio/a single file runs: no playlist, so no names break
            add(True, "fpp", "FPP status: %s - names go up only while your show PLAYLIST is playing on this FPP (start it as a playlist, not a single sequence or Play Media)" % sn)
    else:
        add(False, "fpp", "could not read this FPP's status")
    made = ""
    try:
        made = ensure_simple_break()
    except Exception as e:
        add(False, "playlist", "could not make a simple names break on this FPP: %s" % e)
    try:
        pls = fpp_get(MASTER, "/api/playlists") or []
        if live():
            add(True, "playlist", "names go up during songs on the screens, so no names break playlist is needed")
        if S.get("only_playlists"):
            missing = [p for p in S["only_playlists"] if p.lower() not in [str(x).lower() for x in pls]]
            if missing:
                add(False, "playlist", "names only during: %s - no playlist named %s on this FPP" % (", ".join(S["only_playlists"]), ", ".join("'%s'" % m for m in missing)))
            else:
                add(True, "playlist", "names only during: %s" % ", ".join(S["only_playlists"]))
        if live():
            pass
        elif S["break_playlist"] in pls:
            short = [p for p in pls if p in ("%s 1" % S["break_playlist"], "%s 2" % S["break_playlist"])]
            if is_simple(fpp_playlist(S["break_playlist"])):
                add(True, "playlist", "playlist '%s' found - a simple names break Marquee made, no sequence needed%s" % (
                    S["break_playlist"], " (just made)" if made else ""))
            else:
                add(True, "playlist", "playlist '%s' found%s" % (S["break_playlist"], (" (short breaks: %s)" % ", ".join(short)) if short else ""))
            for t in THEMES.values():
                if t["playlist"] in pls:
                    add(True, "theme", "themed sequence '%s': playlist '%s' found" % (t.get("name", ""), t["playlist"]))
                else:
                    add(False, "theme", "themed sequence '%s': no playlist named '%s' on this FPP (those names go up in the classic break)" % (t.get("name", ""), t["playlist"]))
        else:
            add(False, "playlist", "no playlist named '%s' on this FPP (found: %s)%s" % (S["break_playlist"], ", ".join(pls) or "none",
                "" if S["simple_break"] else (" - make one with your names sequence, or turn on 'Make a simple names break for me' on your website"
                                               if LAST.get("site_simple") else " - make one with your names sequence (or update Marquee on your website: it can make a simple one for you)")))
    except Exception as e:
        add(False, "playlist", "could not list playlists: %s" % e)
    if S["voice"] and site_voice and not live():
        try:
            cmds = fpp_get(MASTER, "/api/commands") or []
            names = set(c.get("name") for c in cmds if isinstance(c, dict))
            if "Play Media" in names:
                add(True, "voice", "this FPP can play spoken names")
            else:
                add(False, "voice", "this FPP has no 'Play Media' command, so spoken names can't play (update FPP)")
            if talk_effects():
                effs = [str(e) for e in (fpp_get(MASTER, "/api/effects") or [])]
                for want in talk_effects():
                    if want in effs or want + ".eseq" in effs:
                        add(True, "voice", "talking effect '%s' found" % want)
                    else:
                        add(False, "voice", "no effect named '%s' on this FPP (found: %s)" % (want, ", ".join(effs) or "none"))
        except Exception as e:
            add(False, "voice", "could not check spoken-name support: %s" % e)
        if not os.access(MUSIC, os.W_OK):
            add(False, "voice", "can't save spoken names in %s" % MUSIC)
    out += screen_checks()
    LASTCHK["list"] = out
    return out, site_ok


def screen_checks(fresh=False):
    """The setup check lines for your screens. fresh=True asks each FPP again instead of trusting what was looked up before."""
    out = []
    add = lambda ok, what, msg: out.append({"ok": bool(ok), "what": what, "msg": msg})
    for sc in S["screens"]:
        try:
            if fresh:
                _info.pop(sc["fpp"] + "|" + sc["model"], None)
            w, h, font = screen_info(sc)
            if w < h:
                add(False, "screen", "%s: overlay model '%s' is taller than wide (%d x %d) - strings and nodes are swapped in xLights" % (sc["name"], sc["model"], w, h))
            else:
                add(True, "screen", "%s: overlay model '%s' on %s is %d x %d, font %s" % (sc["name"], sc["model"], sc["fpp"], w, h, font or "none!"))
                better = fb_instead(sc, w, h)
                if better:
                    add(False, "screen", "%s: '%s' is the whole HDMI screen, so names blank your sequence there while they're up. "
                        "Use '%s' instead (same size, it's what your sequence draws on), and names go up on top of it" % (sc["name"], sc["model"], better))
        except Exception as e:
            msg = "%s (%s): %s" % (sc["name"], sc["fpp"], e)
            if "no overlay model" in str(e) and sc["fpp"].rstrip("/") == MASTER.rstrip("/").replace("://localhost", "://127.0.0.1"):
                ms = fpp_models() or []
                msg += " - models on this FPP: %s" % (", ".join(m["name"] for m in ms) or "none (upload your models with FPP Connect, Models ticked)")
            add(False, "screen", msg)
    return out


def fb_instead(sc, w, h):
    """A screen set to a framebuffer (FB) model when that FPP also has a channel model the same size:
    the channel one is what the sequence draws on, so names on it go up over the sequence instead of blanking it."""
    try:
        models = fpp_get(sc["fpp"], "/api/overlays/models", timeout=3) or []
    except Exception:
        return ""
    mine = [m for m in models if isinstance(m, dict) and m.get("Name") == sc["model"]]
    if not mine or str(mine[0].get("Type", "")).upper() != "FB":
        return ""
    for m in models:
        if isinstance(m, dict) and str(m.get("Type", "")).lower() == "channel" and int(m.get("width") or 0) == w and int(m.get("height") or 0) == h:
            return str(m.get("Name"))
    return ""


def recheck_screens():
    """Every couple of minutes (not during a names break), ask each screen's FPP again in the background,
    so the website shows a TV or projector as reachable once it's turned on, and as off once it's off."""
    t = SCR["thread"]
    if t is not None:
        if t.is_alive():
            return
        SCR["thread"] = None
        new = SCR["result"]
        SCR["result"] = None
        old = LASTCHK["list"]
        if new is None or old is None:
            return
        was = [(c["ok"], c["msg"]) for c in old if c.get("what") == "screen"]
        now = [(c["ok"], c["msg"]) for c in new]
        if was != now:
            merged = [c for c in old if c.get("what") != "screen"] + new
            LASTCHK["list"] = merged
            for c in new:
                log(("screen ok: " if c["ok"] else "screen: ") + c["msg"])
            send_report(merged)
        return
    # every 2 minutes; every 15 seconds while someone has the setup page open on the website
    if time.time() - SCR["t"] < (15 if FAST["until"] > time.time() else 120) or not S["screens"]:
        return
    SCR["t"] = time.time()

    def run():
        try:
            SCR["result"] = screen_checks(fresh=True)
        except Exception:
            SCR["result"] = None
    SCR["thread"] = threading.Thread(target=run, daemon=True)
    SCR["thread"].start()


def send_report(checks, req=""):
    try:
        pull([], None, {"v": VERSION, "checks": checks, "req": req})
    except Exception as e:
        log("could not send the setup check to the website:", e)


def check():
    print("\n=== Marquee names - setup check (v%s) ===\n" % VERSION)
    checks, site_ok = run_checks(load_settings())
    for c in checks:
        print(("[OK] " if c["ok"] else "[X]  ") + c["msg"])
    if site_ok:
        send_report(checks)
    if S["screens"]:
        print("\nShowing a test name on every screen for %s seconds..." % S["show_for"])
        show("MERRY CHRISTMAS!", "#FFFFFF")
    bad = [c for c in checks if not c["ok"]]
    print("\nAll good. Did MERRY CHRISTMAS! appear on your screens?" if not bad
          else "\nFix the [X] lines above, then run --check again. The setup guide explains each one.")


# --------------------------------------------------------------- setup ----
def ask(q, default=""):
    a = input("%s%s: " % (q, " [%s]" % default if default else "")).strip()
    return a or default


def setup():
    print("\n=== Marquee names - setup ===")
    print("Answer each question; press Enter to keep the value in [brackets].\n")
    load_settings()
    cur = dict(S)
    site = ask("Your website address (like https://yourshow.com)", cur["site"])
    if site and not site.startswith("http"):
        site = "https://" + site
    key = ask("Private key (Marquee -> Settings -> Names in Lights)", cur["key"])
    pl = ask("FPP playlist that holds your names break", cur["break_playlist"])
    screens = []
    print("\nScreens: each one is an FPP Pixel Overlay Model (matrix, projector, TV).")
    old = cur["screens"] or []
    i = 0
    while True:
        o = old[i] if i < len(old) else {}
        name = ask("Screen %d name (Enter with nothing to finish)" % (i + 1), o.get("name", "") if o else "")
        if not name:
            break
        host = ask("  FPP address for '%s' (like 192.168.1.50; this FPP = 127.0.0.1)" % name, o.get("fpp", "") if o else "127.0.0.1")
        model = ask("  Overlay model name on that FPP", o.get("model", "") if o else "")
        screens.append({"name": name, "fpp": host if host.startswith("http") else "http://" + host, "model": model})
        i += 1
    data = {k: cur[k] for k in DEFAULTS}
    data.update({"site": site, "key": key, "break_playlist": pl, "screens": screens})
    with open(config_path(), "w") as f:
        json.dump(data, f, indent=2)
    print("\nSaved %s. Running the setup check...\n" % config_path())
    check()


# ---------------------------------------------------------------- main ----
def cfg_stamp():
    try:
        return os.path.getmtime(config_path())
    except OSError:
        return 0
def other_copy():
    """Another names script running from a different place (the plugin's, or one put on the FPP by hand)."""
    me = os.path.abspath(__file__)
    try:
        for pid in os.listdir("/proc"):
            if not pid.isdigit() or int(pid) == os.getpid():
                continue
            try:
                args = open("/proc/%s/cmdline" % pid, "rb").read().split(b"\0")
            except OSError:
                continue
            args = [x.decode("utf-8", "replace") for x in args if x]
            if len(args) == 2 and os.path.basename(args[0]).startswith("python") \
                    and args[1].endswith("marquee_names.py") and os.path.abspath(args[1]) != me:
                return args[1]        # a running copy (not a --check or --test run)
    except OSError:
        pass
    return ""


def wait_until_ready(limit=180):
    """Right after a reboot the network and FPP itself take a minute to come up: wait for both
    (up to 3 minutes) so the first setup check isn't full of start-up errors."""
    host = urllib.parse.urlparse(str(S["site"])).hostname or ""
    t0, said = time.time(), False
    while time.time() - t0 < limit:
        try:
            socket.getaddrinfo(host, 443)
            fpp_get(MASTER, "/api/fppd/status", timeout=3)
            return
        except Exception:
            if not said:
                log("waiting for the network and FPP to finish starting...")
                said = True
            time.sleep(5)


def is_names_script(pid):
    """True if that process is really a names script. After a restart the old number in the lock file
    can belong to something else entirely, and then this copy must not give up."""
    try:
        with open("/proc/%d/cmdline" % pid, "rb") as f:
            return b"marquee_names" in f.read()
    except OSError:
        return False


def single_instance():
    other = other_copy()
    if other:
        log(("the names script you put on this FPP by hand is running (%s) - remove its Run Script command preset; "
             "the Marquee plugin runs it for you now - exiting" if PLUGIN else
             "the Marquee plugin already runs the names script (%s) - you can delete this copy and its Run Script command preset - exiting") % other)
        sys.exit(0)
    try:
        if os.path.exists(LOCK):
            old = int(open(LOCK).read().strip() or 0)
            if old and old != os.getpid() and is_names_script(old):
                log("already running (pid %d) - exiting" % old)
                sys.exit(0)
        open(LOCK, "w").write(str(os.getpid()))
    except (OSError, ValueError):
        pass


def main():
    if len(sys.argv) > 1 and sys.argv[1] == "--setup":
        setup()
        return
    if len(sys.argv) > 1 and sys.argv[1] == "--uninstall":
        load_settings()
        uninstall_playlists()
        return
    if len(sys.argv) > 1 and sys.argv[1] == "--restore":
        load_settings()
        restore_playlists()
        return
    if len(sys.argv) > 1 and sys.argv[1] == "--check":
        check()
        return
    if len(sys.argv) > 2 and sys.argv[1] == "--test":
        load_settings()
        try:
            pull([])                      # your screens come from the website
        except Exception as e:
            print("could not reach the website:", e)
        print("shown on %d screen(s)" % show(sys.argv[2].upper(), "#FFFFFF"))
        return
    single_instance()

    def on_stop(*_):
        # 3.19.0: stopped in the middle of a break: take a kid's picture or name down, so no screen keeps showing it
        try:
            if PIC_ON or HELD:
                clear_pictures()
        finally:
            os._exit(0)
    import signal
    signal.signal(signal.SIGTERM, on_stop)
    problems = load_settings()
    while problems and not (S["site"] and S["key"]):
        for p in problems:
            log("setup problem:", p)
        time.sleep(60)                        # wait for the settings file, check again in a minute
        problems = load_settings()
    wait_until_ready()
    move_old_files()
    tidy_voice()
    log("started v%s; %s; screens: %s" % (
        VERSION, "names during songs" if live() else "break playlist '%s'" % S["break_playlist"], ", ".join("%s=%s on %s" % (s["name"], s["model"], s["fpp"]) for s in S["screens"]) or "none"))
    checks, site_ok = run_checks(problems)
    for c in checks:
        log(("ok: " if c["ok"] else "PROBLEM: ") + c["msg"])
    if site_ok:
        send_report(checks)
    if CHECK["want"] == "changed":      # the first check already used the website's settings
        CHECK["want"] = ""
    simple_t = time.time()
    done = []
    queued = QUEUED['on'] = False
    last_check = 0.0
    color = "#FFFFFF"
    idle_said = 0.0
    other_said = 0.0
    every = float(S["check_every"])
    cfg_seen = cfg_stamp()
    me_seen = self_stamp()
    while True:
        try:
            if self_stamp() != me_seen and self_stamp():
                time.sleep(2)                 # let the copy or update finish writing it
                restart_self("names script updated - starting the new version")
            if os.path.exists(os.path.join(DATA, "restart")) or cfg_stamp() != cfg_seen:
                try:
                    os.remove(os.path.join(DATA, "restart"))
                except OSError:
                    pass
                restart_self("settings changed - restarting")
            st = master_status()
            count_songs(st)
            if time.time() - LAST.get("tidy_t", 0) > 3600 and not in_break(st):
                LAST["tidy_t"] = time.time()
                tidy_voice()                  # 3.19.0: old spoken names and mixes go (30 days / a day)
            if not in_break(st):
                if CHECK["want"]:                                   # "Check again" on the website, or settings changed there
                    req = "" if CHECK["want"] == "changed" else CHECK["want"]
                    CHECK["want"] = ""
                    if req:
                        CHECK["done"] = req                          # so the check-ins during the check don't ask again
                    checks, site_ok = run_checks(load_settings_keep())
                    log("setup check%s: %s" % (" (asked for on the website)" if req else " (settings changed)",
                        "all good" if all(c["ok"] for c in checks) else "; ".join(c["msg"] for c in checks if not c["ok"])))
                    if site_ok:
                        send_report(checks, req)
                    if req:
                        CHECK["done"] = req
                    PL_SENT["t"] = 0                                # send the FPP's playlists and models again too
                    simple_t = time.time()
                    last_check = 0.0
                if TESTS["want"]:                                   # "Send a test name" on the website
                    t = TESTS["want"]
                    TESTS["want"] = None
                    TESTS["done"].add(str(t["id"]))
                    text = str(t.get("text") or "TEST")[:40]
                    n = show(text, "#FFFFFF")
                    log("test name %r from the website shown on %d screen(s)" % (text, n))
                    TESTS["results"].append({"id": str(t["id"]), "screens": n, "of": len(S["screens"]), "t": int(time.time())})
                    last_check = 0.0
                if time.time() - simple_t > 300:                     # the simple names break follows timing changes
                    simple_t = time.time()
                    try:
                        ensure_simple_break()
                    except Exception as e:
                        log("could not update the simple names break:", e)
                recheck_screens()
            if in_break(st):
                if BG["thread"] is not None:                  # don't wait for a check-in that's still going
                    BG["thread"].join(0)
                done += run_break(color)
                BRK["end"] = time.time()
                SONGS.update(key=None, played=0)          # start counting songs again
                queued = QUEUED['on'] = False
                QUEUED["now_t"] = 0
                try:
                    try:
                        now_st = master_status()
                    except Exception:
                        now_st = None
                    # report what was shown (the next break must not show them again), and that the song count
                    # starts over: 3.16.3 - without it the website kept saying "after this song" for a while
                    after = pull(done, now_st) or {}
                    WAITING["n"] = len(after.get("names") or [])
                    done = []
                except Exception as e:
                    log("could not tell the website which names were shown:", e, "- trying again shortly")
                last_check = time.time()
                continue
            res = bg_take()
            if res is not None and "_failed" in res:
                done = res["_failed"] + done
                res = None
            if status_name(st) == "playing" and names_allowed(st):
                LAST["show_t"] = time.time()             # 3.18.4: the show is on (for the last names break when it stops)
            stopping = status_name(st).startswith("stopping")
            if LAST.get("end_more_t") and not done and not stopping:
                end_break_more(st)                      # 3.18.17: the rest of the names, after the last break
            if stopping and LAST.get("show_t"):
                # 3.18.15: FPP's scheduler is ending the show after this song: wait for the real end
                LAST["show_t"] = time.time()
                LAST["graceful_t"] = time.time()
            elif status_name(st) == "playing" and not names_allowed(st) and LAST.get("show_t") \
                    and time.time() - LAST["show_t"] < 30 and time.time() - LAST.get("graceful_t", 0) < 900 \
                    and not in_break(st):
                LAST["show_t"] = 0                       # 3.18.15: the show ended and another playlist (static) started
                if BG["thread"] is not None:
                    BG["thread"].join(5)
                end_break(st)
            if status_name(st) != "playing":
                queued = QUEUED['on'] = False
                if LAST.get("show_t") and time.time() - LAST["show_t"] < 30 and not stopping:
                    LAST["show_t"] = 0
                    if BG["thread"] is not None:
                        BG["thread"].join(5)
                    end_break(st)
                if res:
                    waiting = len(res.get("names") or [])
                    WAITING["n"] = waiting
                    if waiting and time.time() - idle_said >= 600:   # say why names wait, every 10 minutes at most
                        idle_said = time.time()
                        log("%d name(s) waiting, but FPP is '%s', not playing a playlist - names go up once your show playlist plays on this FPP"
                            % (waiting, status_name(st) or "?"))
                if done or time.time() - last_check >= (5 if SUPPORT["on"] or time.time() < FAST["until"] else 60):   # idle: once a minute (every 5 s while someone is setting up or in support)
                    if bg_pull(done, st):
                        last_check = time.time()
                        done = []
                time.sleep(0.5)          # watch closely: a names break started by hand is caught within half a second
                continue
            # 3.18.7: tonight is canceled on the website: stop the show playlist (and keep it stopped if the
            # scheduler starts it again). Only your show playlists when you've picked them ("names only during"),
            # so a static display keeps playing; with none picked, whatever is playing.
            if S.get("cancel_stop", True) and not in_break(st) and cancel_in_force():
                if not (S.get("only_playlists") or []):
                    # 3.19.0: with no show playlists picked, we can't tell the show from a static display: stop nothing
                    if time.time() - LAST.get("cancel_said", 0) > 3600:
                        LAST["cancel_said"] = time.time()
                        log("tonight's show is canceled, but no show playlists are picked under 'Names only during' "
                            "on the website, so nothing is stopped here. Pick your show playlists there to have a cancel stop them")
                    cancel_pick = False
                else:
                    cancel_pick = names_allowed(st)
            else:
                cancel_pick = False
            if cancel_pick:
                if time.time() - LAST.get("cancel_cmd", 0) > 20:
                    LAST["cancel_cmd"] = time.time()
                    LAST["show_t"] = 0           # not the end of a show night: no last names break for this
                    queued = QUEUED['on'] = False
                    try:
                        fpp_command(MASTER, "Stop Now", [])
                        log("tonight's show is canceled on the website - stopped '%s' on this FPP" % (playlist_name(st) or "the show"))
                    except Exception as e:
                        log("tonight's show is canceled, but the show couldn't be stopped:", e)
                if time.time() - last_check >= 20 and bg_pull(done, st):   # keep checking in, to hear if it's back on
                    last_check = time.time()
                    done = []
                time.sleep(1)
                continue
            # 3.18.5: FPP keeps one "play after this song" spot. If a Remote Falcon request (or anything else) is put
            # there after our names break, it replaces the break: a new song starts instead and the names never go up.
            # Seen that? Line the break up again after this song (before, it waited for a break that never came).
            if queued and QUEUED.get("seq") is not None:
                seq_now = str(st.get("current_sequence") or "")
                if seq_now and seq_now != QUEUED["seq"]:
                    queued = QUEUED['on'] = False
                    QUEUED["seq"] = None
                    LAST["mix_wait_said"] = False
                    names_q = QUEUED.get("names") or []
                    # 3.18.8: a Remote Falcon request goes in last, a few seconds before the song ends, so lining the
                    # break up again after the next song just gets it bumped again on a busy night. Play it now:
                    # FPP pauses the song that just started and picks it up where it paused after the names.
                    if names_q and elapsed(st) < 4:
                        try:
                            pl = queue_break(names_q, now=True)
                            queued = QUEUED['on'] = True
                            QUEUED["now_t"] = time.time()
                            log("the names break got bumped by another song (often a Remote Falcon request) - playing "
                                "it now, then '%s' picks up where it paused" % (seq_now.rsplit(".", 1)[0] or "the song"))
                        except Exception as e:
                            log("the names break got bumped and could not be played now:", e, "- lining it up again after this song")
                    else:
                        log("the names break didn't play - another song took its place after '%s' (often a Remote Falcon "
                            "request) - lining it up again after this song" % (playlist_name(st) or "the song"))
                    last_check = 0.0
            # 3.18.8: a break put in "now" that never started (FPP refused it): line it up the normal way
            if queued and QUEUED.get("now_t") and time.time() - QUEUED["now_t"] > 20:
                QUEUED["now_t"] = 0
                queued = QUEUED['on'] = False
                log("the names break didn't start - lining it up again after this song")
            # 3.18.11: the "send your name" sequence just started while names are waiting or a names break just
            # played: skip it this time, so it never plays right before or after the names
            if is_promo(st):
                pkey = "%s|%s" % (playlist_name(st), (st.get("current_playlist") or {}).get("index", "") if isinstance(st.get("current_playlist"), dict) else "")
                if pkey != LAST.get("promo_key"):
                    LAST["promo_key"] = pkey
                    recent = BRK["end"] and time.time() - BRK["end"] < 90
                    if elapsed(st) < 8 and (WAITING["n"] > 0 or queued or recent):
                        try:
                            fpp_command(MASTER, "Next Playlist Item", [])
                            log("skipped '%s' - %s" % (S["promo"], "names just went up" if recent else "names are waiting"))
                        except Exception as e:
                            log("could not skip '%s':" % S["promo"], e)
            else:
                LAST["promo_key"] = None
            adv = ADVISORY["now"]
            if adv and adv.get("text") and time.time() - ADVISORY["last"] >= float(adv.get("every") or 180):
                ADVISORY["last"] = time.time()
                keep = S["show_for"]
                S["show_for"] = 6
                try:
                    if show(str(adv["text"])[:60], "#FFCC33"):
                        log("traffic alert on the screens:", adv["text"])
                finally:
                    S["show_for"] = keep
            if time.time() - last_check >= (min(every, 5) if SUPPORT["on"] or time.time() < FAST["until"] else every):
                if bg_pull(done, st):
                    last_check = time.time()
                    done = []
            if res is not None:
                data = res
                color = data.get("color") or color
                waiting = len(data.get("names") or [])
                WAITING["n"] = waiting
                if waiting and not names_allowed(st):
                    if time.time() - other_said >= 600:   # say why names wait, every 10 minutes at most
                        other_said = time.time()
                        log("%d name(s) waiting - '%s' isn't one of your names playlists (%s), so they wait for it"
                            % (waiting, playlist_name(st) or "?", ", ".join(S["only_playlists"])))
                    time.sleep(1)
                    continue
                if waiting and live():
                    shown = show_live(data.get("names") or [], color)
                    if shown:
                        done += shown                     # reported at the next check-in, right away
                    last_check = time.time() - every + 2  # check again soon for more
                    continue
                if waiting and not queued and not break_due(waiting):
                    if time.time() - other_said >= 600:
                        other_said = time.time()
                        log("%d name(s) waiting - names go up after every %d songs (%d played since the last break)"
                            % (waiting, int(S["every"]), SONGS["played"]))
                elif waiting and not queued and is_promo(st):
                    # 3.18.11: names sent while the "send your name" sequence plays go up after the next song,
                    # not right after it
                    if not LAST.get("promo_said"):
                        LAST["promo_said"] = True
                        log("%d name(s) waiting - they go up after the next song, not right after '%s'" % (waiting, S["promo"]))
                elif waiting and not queued:
                    LAST["promo_said"] = False
                    wait_for = mix_later(st, data.get("names") or [])
                    if wait_for:
                        # 3.18.1: names mixed into the break music: line the break up near the end of the song,
                        # so names sent during it make this break, not the next one
                        if not LAST.get("mix_wait_said"):
                            LAST["mix_wait_said"] = True
                            log("%d name(s) waiting - the break music with the names is made %ds before this song ends, "
                                "so names sent during it go up too" % (waiting, MIX_LEAD))
                        last_check = time.time() - every + max(1.0, min(float(every), wait_for))
                    else:
                        LAST["mix_wait_said"] = False
                        names_now = data.get("names") or []
                        if MIX_LEAD and mix_why_not(st) == "":
                            try:
                                fresh = pull([], st)     # the very latest names, right before the file is made
                                if isinstance(fresh, dict) and fresh.get("names"):
                                    names_now = fresh["names"]
                            except Exception:
                                pass
                        pl = queue_break(names_now)
                        QUEUED["names"] = names_now
                        QUEUED["now_t"] = 0
                        queued = QUEUED['on'] = True
                        QUEUED["seq"] = str(st.get("current_sequence") or "")   # 3.18.5: to notice if another song takes its place
                        log("%d name(s) waiting - '%s' queued after the current song" % (len(names_now), pl))
            time.sleep(0.25 if queued else 1)   # a break is coming: catch its start within a quarter second
        except Exception as e:
            log("problem:", e, "- trying again shortly")
            time.sleep(every)


if __name__ == "__main__":
    main()
