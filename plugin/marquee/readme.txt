=== Marquee – Show Website for xLights & FPP ===
Contributors: alateka
Donate link: https://www.buymeacoffee.com/marqueeforxlights
Tags: christmas lights, xlights, fpp, remote falcon, light show
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.20.40
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A complete website for your Christmas light show: show status, Now Playing from Remote Falcon, weather, song voting, a Kids' Corner with a Light Lab and contest, Your Name in Lights on your FPP screens, and an installable app with alerts.

== Description ==

Marquee turns a WordPress site into your light show's home page. Answer a few questions in the setup wizard and it is ready.

* **Show status and countdown** – show tonight, starting soon, canceled or off season, updated by itself.
* **Tonight's Show** – radio station, show hours, Now Playing and Up Next from Remote Falcon, directions.
* **Weather** – now and tonight hour by hour, with live radar (National Weather Service in the US, Windy.com everywhere else).
* **Songs & Videos** – this year's sequence videos and favorite-song voting with a weekly Fan Favorite.
* **Kids' Corner** – Your Name in Lights, Make a Light Show (the Light Lab, with an optional contest and Show Wall), coloring pages and games.
* **Your Name in Lights** – kids send a first name; a small script on your FPP shows it on your matrix, projector or TV between songs. Optionally only from phones at your show.
* **App and alerts** – visitors add the show to their phone's home screen and get a buzz when the lights come on (needs https).
* **Show Control** – night-of switches: cancel tonight's show, pause names, send an alert.
* **Show Manager** – the same show-night controls on your phone at yourshow.com/manage, plus contest and guestbook approval. Give helpers a "Show helper" account that can use it and nothing else.
* **Guestbook**, **donation link** with QR code, **Before You Visit** tips and social links.

Use it with the free **Marquee Festive** theme for the full Christmas look, or with any theme: every section is a block (look for the "Marquee (light show)" group) or a shortcode like `[marquee_kids]`.

Your website never connects into your house. Remote Falcon is reached with your API keys from the server, and your FPP reaches out to the website, so no ports are opened.

== Installation ==

1. Plugins → Add New → Upload Plugin → choose the Marquee zip → Install → Activate.
2. The setup wizard opens. Fill in your show, location, schedule and (optionally) Remote Falcon. For Now Playing, the Remote Falcon plugin must be installed on your FPP.
3. Optional: install the Marquee Festive theme (Appearance → Themes → Add New → Upload Theme).
4. Follow the setup checklist at the top of Marquee → Settings.

For Your Name in Lights, see Marquee → Settings → Names in Lights → Connect your FPP.

== Frequently Asked Questions ==

= Do I need Remote Falcon? =
No. Without it the site still shows status, hours, weather and the Kids' Corner. Remote Falcon adds Now Playing, the playlist and song voting.

To use it you need a free Remote Falcon account **and the Remote Falcon plugin installed and running on your FPP** (FPP → Content Setup → Plugin Manager → Remote Falcon, then paste your show token from Remote Falcon). That plugin tells Remote Falcon what is playing; Marquee reads it from Remote Falcon with your API keys. Without the FPP plugin, Now Playing stays empty even if the connection test passes.

= Does it work with my theme? =
Yes. With the Marquee Festive theme the show sections use its look. With any other theme they get Marquee's own clean styling and use your theme's fonts.

= Where do I report problems? =
Marquee → Settings → "Send feedback", or email support@alateka.com.

== Changelog ==

= 0.20.40 =
* FPPs now send their private key in the request itself, not in the web address (so it stays out of your web host's logs). Needed for FPP plugin 3.19; older FPP plugins keep working.

= 0.20.39 =
* Guestbook messages in Show Control and the Show Manager show "&", quotes and apostrophes as typed (they showed "&amp;").
* FPP plugin 3.18.17 script copy: the last names break plays again for names that didn't fit.
* The picture picker only shows when the server can draw the pictures (support report says if not).

= 0.20.38 =
* After sending a name, the phone keeps its place in line up to date: about how many songs, up next, look at the screens now, and when it went up.
* Kids pick a little picture for their name (Santa, star, tree, present, snowman, bell, heart); it goes up with the name, laid out for each screen. FPP plugin 3.18.14.
* Kids pick their name's color on the form (red, green, blue, purple, pink, gold or the show's color); the name goes up in that color. FPP plugin 3.18.13.
* FPP plugin 3.18.12: on busy nights, once a full break's worth of names is waiting, a names break plays after every song until the line is short again.

= 0.20.37 =
* New: pick your "send your name" sequence (Settings -> Names in Lights). When names are waiting or just went up, the FPP skips it that time, so it never plays right next to a names break. FPP plugin 3.18.11.

= 0.20.36 =
* Tonight's playlist leaves out the songs ticked under "Leave out of song voting" (the Pick the Next Song list already did).
* New per-screen choice, Behind the name: Black blanks the rest of the screen while a name is up (stops the flicker some screens get when a names sequence plays). FPP plugin 3.18.10.
* FPP plugin 3.18.9 script copy: the log says when a names break stops early.

= 0.20.35 =
* Canceling tonight's show (Show Control or the Show Manager) now also stops the show playlist on the FPP and keeps it off for the night (FPP plugin 3.18.7). On by default.
* Show Control and the Show Manager on your phone: Just shown is grouped by night (Tonight, Last night, then the day and date), so tonight's names don't mix with yesterday's.

= 0.20.32 =
* Top menu on phones: long button words (like "Vote For Next Song") wrap onto two lines instead of running into the next button.
* Kids' Show Wall: a Leaders box with the top 3 shows by hearts (tap one to watch it) and a few numbers: shows made, hearts given, designers' ages and the favorite song.

= 0.20.31 =
* Sponsors: counts how many times visitors saw the sponsor logos and how many clicks each sponsor's logo got this season (Settings → Home page → Sponsors, and Show Control).
* New Become a Sponsor page: why sponsor, real numbers from your season, what sponsors get, up to three levels with prices, and a request form that emails you and keeps the request in Marquee.
* Countdown: no longer counts down to a show that has already started when the host serves an old cached copy of the page.
* Donate: the QR code hides on phones and tablets, where the Donate button does the job.
* Sponsors: new Logo size setting (Normal / Large) so logos with small print are readable. On phones they stay two per row, just taller.

= 0.20.30 =
* Tonight's Playlist: with the Remote Falcon picker set up, the button opens it (Pick the Next Song) instead of going to Fan Favorite.
* Photo frame: on iPhone and iPad, Save the picture opens the share sheet with Save Image, so the picture goes straight to Photos.
* Pick the Next Song hides when the FPP says the show playlist isn't playing, not just outside show hours.

= 0.20.29 =
* Names still waiting when the show ends: when the show stops for the night (near closing time) with names waiting, the names break plays one last time for them. On by default (Names in Lights settings). Needs FPP plugin 3.18.4.

= 0.20.28 =
* Home page: the photo frame (Take a picture) now comes after Before You Visit.

= 0.20.27 =
* Home page: the "Show Planned as Scheduled" banner now steps aside while the show is running, and comes back after. A canceled-night banner always shows.

= 0.20.26 =
* Photo frame, group pictures: a wide (landscape) photo gets the wide version of each built-in frame, with a smaller sign low on the snow so it doesn't cover faces. In your own tall frames, a wide photo is fit whole (nobody cut off) with a soft copy of it filling the rest.
* Voice volume: Names in Lights → Voice has a Voice volume setting (quieter or louder than the music, on the speakers and in PulseMesh). Needs FPP plugin 3.18.2.
* Top menu: Settings → Home page → Top menu turns the Videos, Fan Favorite and Pick the Next Song buttons on or off and changes their words, so they fit on a phone without More.

= 0.20.24 =
* Top menu: "Vote" is now "Fan Favorite" (the hearts), and while the show is running a "Pick the Next Song" link opens the Remote Falcon picker right away, so visitors don't mix the two up.

= 0.20.23 =
* Pick the Next Song on phones: the message after tapping Vote now stays on screen (it was off screen above the list). On iPhones the Vote/Pick button could wait forever when Safari held back the location question. It now stops after 15 seconds and says what to do. It also stops waiting if Remote Falcon doesn't answer.

= 0.20.22 =
* Photo frame: visitors take a picture and get it back in a Christmas frame, ready to save or share. The photo never leaves their phone. Turn it on in Settings → Your home page → Photo frame.
* Four built-in frames (Red & Gold, Green & Gold, Purple & Silver, Blue & Silver) with a sign showing your show's name, the year and your website, plus your logo if you add one.
* Your own frames: upload up to 6 frame pictures (PNG with a see-through window). Visitors pick the one they like.
* Shorter home page: the Songs, Kids' Corner and Guestbook links are now snow-topped cards, side by side.
* The guestbook can have its own page (Settings → Guestbook → "Give the guestbook its own page"). The home page then shows a Guestbook card instead of all the messages.
* The countdown hides while the show is on or canceled tonight.

= 0.20.21 =
* Donation banner: upload your own picture (like a charity's banner) in Home page → Donate. Tapping it opens your donation link, and it shows instead of the button and QR code. The "$" badge on the QR code only shows for Cash App links.
* Live camera from an IP camera: the Live camera box now takes an embed link from a service like RTSP.me (or the whole embed code), as well as YouTube.

= 0.20.20 =
* Pick which nights use the weekend hours (Settings → Show details → Schedule). Friday and Saturday unless you pick others, like Friday through Sunday. The labels follow the nights you pick.

= 0.20.19 =
* Vote list on phones: the "Now playing" tag no longer squeezes the song name into a narrow column. It now sits on the top edge of the song that is playing.

= 0.20.17 =
* Weather: when a weather check fails, your site keeps showing the last good weather (up to 3 hours old) and tries again a minute later, instead of "Weather is temporarily unavailable". Each check also tries twice before giving up.
* Social media: a new last step in the Facebook setup, "Switch your Meta app to Live". New Meta apps start in Development mode, where only the app's owner can see what Marquee posts. Connected sites get the same steps under "You can see the posts but nobody else can?".
* Weather: US shows get a backup source. If Open-Meteo can't be reached, the weather comes from the National Weather Service instead (free, no key), with the same look.

= 0.20.16 =
* Guestbook: an emoji in a message (like a heart) no longer leaves a big gap in the text. It was sized like a photo.

= 0.20.15 =
* Names in Lights, Voice: "Mix the names into the break music (for PulseMesh)". Phone audio apps play their own copy of each audio file, so they missed names said over the break. With this on, the FPP plugin (3.18) mixes the next names into a copy of the break's music a song ahead and plays that, so speakers, FM and phones all hear them. Names sent after the file is made go up in the next break. Needs your own names break audio (First name at and Closing starts at).
* Bundled FPP plugin 3.18.0.

= 0.20.14 =
* Guestbook: reply to messages from the Show Manager (Approve tab). Your reply shows under their message on the guestbook, labeled with your show's name. Replying to a waiting message approves it too. Messages from the last 3 days can get a reply, or have it changed. If the visitor's phone has your show's alerts on, it gets a buzz with your reply.
* Names in Lights: "Then they wait" setting, next to "Names each phone can send" (Settings and the Show Manager's Names tab). Pick 1 to 24 hours. A phone that used up its names is told what time it can send again.
* Name buzz in three steps when it's a few songs away: "Got it, about 3 songs" right after the kid asks, "Get ready, after this song" when the last song before the names break starts, then "Look at the screens" when the break starts. A name that doesn't fit in a full break is told it's in the next one.
* Bundled FPP plugin 3.17.7: reports how many names fit in a break (so only the kids going up get buzzed); an emptied talking-faces box now turns the faces off; Santa never talks over himself (a long name, or Santa answering a "Hi Santa!", gets a longer turn, and the next name waits until he has finished).

= 0.20.13 =
* Songs page: sequence videos no longer freeze on computers while the snow is falling. The snow now holds still while a video pop-up is open and falls again when you close it.

= 0.20.12 =
* Names in Lights: new "Repeat names to fill the break" switch (Settings → Names in Lights, names break tab). On, as before: with fewer names than your break has room for, they go up again. Off: each name goes up once. Needs the FPP plugin 3.17.3 or newer.
* "Buzz me when my name is up" waits for the names break to actually start (or, with names during songs, for the show to be playing). It never buzzes while nothing is playing. With the FPP plugin 3.17.3, the buzz comes right as the break starts, a few seconds before the first name.

= 0.20.11 =
* Pick the Next Song hides itself while Viewer Control is off in Remote Falcon, and comes back within about 30 seconds of turning it on. Prefer the "picking is closed" message with the song list? Pick "Show it with my message and the song list" in Settings → Connections.

= 0.20.10 =
* Pick the Next Song shows the same song covers as your Songs page: your own picture for each song, Remote Falcon's artwork, or one Marquee found. Songs set to "No cover" stay without one.

= 0.20.9 =
* Pick the Next Song: your own message for nights song picking is closed (Settings → Connections → Remote Falcon), like "Voting is closed tonight for our special opening show". While Viewer Control is off in Remote Falcon, visitors see that message and the song list, without the pick buttons.

= 0.20.8 =
* Show address: type your street address and the house is found for you (US Census Bureau address finder in the US, OpenStreetMap elsewhere), not just the middle of the ZIP code or town. No need to click Find: it looks up the address when you leave the box, press Enter or save.
* Settings warns when your show's location is only the middle of your ZIP code or town, under the address and next to "Only at the show", with how to set the exact spot from Google Maps.
* Only at the show: turning it on or off works right away, even on sites with a page cache. Phones also take a fresh location reading every time a name is sent.

= 0.20.7 =
* Tonight's Show: a new switch hides the Now Playing box, for shows that don't use Remote Falcon. Settings → Home page → Tonight's Show.

= 0.20.6 =
* Weather: the weather words (Partly Cloudy, Rain, Snow…) now show in Spanish and French, and long words no longer push the weather box wider than a phone screen.
* Tonight's Show: the show hours always stay inside their box. On narrow screens the day wraps onto its own line and the times stay together.
* Weather radar: it no longer stretches into a tall strip when the box next to it (Tonight's Show) is taller; the weather sits in the middle of its box instead.

= 0.20.5 =
* Canadian and UK spelling: set Settings → General → Site Language to English (Canada) or English (UK) and the website says colour, favourite, neighbours, cancelled and centre, with "Postal code" or "Postcode" instead of ZIP code. The Kids' Corner colouring door changes too. UK English also uses customise and synchronise. Australia, New Zealand, Ireland and South Africa get the UK spelling.

= 0.20.4 =
* 17 new pictures for your numbers, tips and fact cards, including show gear: LED panel, TV, projector, controller, computer, pixels, power, plug, speaker, FM transmitter and Wi-Fi, plus calendar, people, snowflake, candy cane and arch. Settings shows the picture next to each list.
* Show Facts: "Above the photo" puts the headline in a dark strip above your photo, so it never covers your display.
* Show Facts, Boxes style: the Did You Know? cards now look like the home page tips: picture on top, then the gold words, then the fact.
* A small "Show website by Marquee" line at the bottom of the page, linking to the Marquee page. Turn it off in Settings → Home page → Bottom of the page.
* Phones: the language buttons no longer cover the last line at the bottom of the page.

= 0.20.3 =
* Show Facts, Boxes style: your photo now shows too, with the headline and line on it, above the number boxes.
* Show Facts: the photo keeps its own shape, so a wide night photo of your house shows whole instead of being zoomed in and cut off. On phones the words go under the photo.
* Show Facts: pick where the headline goes: on the photo at the top, at the bottom, or under the photo.

= 0.20.1 =
* Show Facts: the page title, headline, line, the Did You Know? and Fan Favorites titles, and every fact card can have their own words in each language you turned on. The two part titles can now be changed too.
* Countdown: type your own words for while the show is on (Home page → Countdown), in each language.
* Song voting list is taller (about 8 songs before it scrolls, on phones too).
* Tonight's Playlist: a "Vote for your favorite" button straight to song voting.
* Box colors: with every box set to one color, the glow around the boxes follows it too.
* Get the App: a switch for the whole box (Home page → Get the App).
* Names in Lights: big LED matrices (up to 256 pixels tall) get matrix-sized letters, and each screen has Bigger or smaller (names script 3.17).
* In English, Spanish and French.

= 0.20.0 =
* New: make your own pages. Show Boxes (red, green, blue or night, with snow on top and lights around them) hold anything: words, photos, videos, columns, buttons. Ready-made kinds: Photo & Words, People, Then & Now, Questions, Photo Gallery.
* Each box has its own see-through slider (or follows your website's setting), an optional ribbon title, and switches for the snow and the lights.
* New pages can start from a layout in your show's colors: Our Story, Questions & Answers, Photo Gallery, Meet the Team, Give Back.
* The Live Camera block has its own settings: your live camera or a different YouTube link, its title and words, only during show hours, and the box color and see-through.
* Your pages get a button at the top of the website (you can turn it off for each page). On phones, extra buttons go under More.
* In English, Spanish and French. Marquee Festive 2.23.0 draws the new pages.

= 0.19.0 =
* New: Show Facts, a page about your show with its own button at the top next to Kids' Corner. Turn it on and fill it in under Marquee → Settings → Show Facts.
* Two page styles to pick from: Photo or Boxes.
* Three parts, each with its own switch (a hidden part's title goes too): your show (a photo you upload, a headline and your Behind the Lights numbers counting up), Did You Know? fact cards, and Fan Favorites by year (the top 5 songs with a light string as long as their votes).
* Years with song voting fill in by themselves and are kept when you clear the votes for a new season. Type in the top songs for years before you had voting.
* Also a Show Facts block and [marquee section="facts"] for other themes. Switch it on or off from Show Control or the Show Manager on your phone. In English, Spanish and French.
* Settings reorganized, one page at a time. Your show: Start here, Show details, Connections. Your pages: Home page (every box from top to bottom, each with its switch on it and all its words), Songs & Videos, Kids' Corner, Names in Lights, Show Facts. Settings that were in two places now live in one; other-language words sit under each text box.
* Appearance → Customize keeps just the look (look, box colors, see-through, snow, background photo) while Marquee is on. Show Control and the Show Manager are unchanged; the Show me how tours follow the new layout. All settings are kept.
* Fixed: putting a title back to its standard words now really goes back to the standard (and follows each visitor's language).
* Also in this version: long playlists (more than 12 songs) scroll inside their own box (0.18.4, not released on its own).

= 0.18.4 =
* Tonight's Playlist: with more than 12 songs, the list stays a fixed height and scrolls inside its own box, so visitors reach the rest of the page right away. A line above it says how many songs there are, and the box scrolls by itself to the song playing now.
* In English, Spanish and French. Marquee Festive 2.21.1 has the same change.

= 0.18.3 =
* Marquee Festive 2.21.0: new "See-through boxes and titles" slider in Customize → Look, from Solid to 50% see-through, with a live preview as you slide. Your page picture shows through the boxes and the section titles; the words, lights and borders stay bright. Works with every look and every box color.
* Marquee Support knows about the new setting.

= 0.18.2 =
* Guestbook: robot messages now go straight to Comments → Spam instead of waiting in Pending. Messages sent without the form, sent in a few seconds, sent without anyone typing, or with links or spam words are caught. Real visitors don't see anything different.
* Guestbook: robot messages already waiting in Pending are moved to Spam once, and guestbook spam is emptied after 30 days.
* Guestbook: optional free "I'm not a robot" check (Cloudflare Turnstile): add its two keys in Customize → Guestbook.
* In English, Spanish and French. Marquee Festive 2.20.1 has the same guestbook changes.

= 0.18.1 =
* Get help: asks for your email (filled in with yours) so Marquee Support can always reach you. Every support email now starts with your name, email and website, and answers from Marquee Support go to the email you typed.
* In English, Spanish and French.

= 0.18.0 =
* New: Suggest an idea (Marquee → Suggest an idea, also in Settings → Help). Pick the kind of idea, write it, add a screenshot if you like and your email for an answer, and it's sent to Marquee Support from your website. No email app needed. The ideas you've sent are listed under the form.
* Kids' Corner: the four door pictures now have see-through edges, so your page's background (and its lights) shows all around them instead of a dark box. The shadow and the glow when you point at a door follow the sign's shape.
* Kids' Corner: the "At showtime" and "Just for fun" signs now fully cover the sign painted on the door.
* The names script for FPP is 3.16.3: the first name waits the full "every N songs", and the website's "after this song" message is right after a names break.
* In English, Spanish and French. Marquee Festive 2.20.0 has the same door changes.

= 0.17.0 =
* New: Sponsors. A "Thank You to Our Sponsors" box on your home page, full width between the guestbook and Donate / Stay Connected, for the local businesses that support your show. Turn it on in Features & pages, and add sponsors in Sharing & donations: a logo from your Media Library, the business name, their website (clicking the logo opens it) and an optional short line. Reorder with the arrows.
* Pick the box color (green, red or blue), and turn the box on or off from Show Control or the Show Manager on your phone.
* Optional thank-you line under the title (empty shows just the logos), and an optional "Want to sponsor the show? Get in touch" link to an email address or a web page.
* Logos sit on light cards so any logo stays readable. Rows even out by themselves (6 sponsors = 3 + 3, 7 = 4 + 3), 2 per row on phones. With no sponsors, or switched off, the box isn't there at all.
* Also a Sponsors block and [marquee section="sponsors"] for other themes. In English, Spanish and French.
* Marquee Festive 2.19.0 adds the box to the home page.

= 0.16.1 =
* Screen status stays up to date: the FPP checks each TV, projector and matrix again every couple of minutes (names script 3.16.1), so a screen shows as ready once it’s turned on, and as off once it’s off.
* When more than one screen can’t be reached, the setup panel names all of them.
* Fixed: after the FPP restarted, the names script could think it was already running and not start (names and test names stopped going up). It now starts every time.
* A Check again button right next to a screen that can’t be reached, and while you have the setup page open the FPP looks again every 15 seconds.

= 0.16.0 =
* Names break with no fixed timing (names script 3.16.0): with Marquee's simple names break, the FPP now runs the break itself. The show pauses, the intro plays, each name is up for as long as it takes to read and say, then the outro. One name makes a short break, six a longer one, and a name can never run into the outro. Build the names break audio again once to get it. Shows with their own names sequence keep the timed break.
* Readable text by itself: on Automatic, a pixel matrix shows the message still on one to three centered lines when the letters come out big enough to read, otherwise it scrolls at reading speed. A long message gets fewer, longer turns instead of rushing across. The old "Names per break" is now "Most names per break", under a new Timing section with the other settings you don't normally need.
* Last names breaks: the setup panel at the top of Names in Lights shows what each break did: every name, whether it went up on your screens, and whether it was said (or why not). No FPP logs needed.
* Spoken names play under a fresh file name every time, so a name that comes round again (the same voice clip) is never silent.
* Your own names break audio: "First name at" and "Closing starts at" are now on the website, under Use my own names break audio, instead of on the FPP's Marquee page.
* The Marquee plugin for FPP now installs on FPP 9 too.

= 0.15.1 =
* Names script 3.15.3: scrolling names in the short break for 1 or 2 names move slower again with "Names per break" under 6. Each name goes up once and gets the whole stretch, instead of twice at full speed.
* Names script 3.15.3: Still text on a pixel matrix goes on two (or three) centered lines when that makes the letters bigger, like "MERRY CHRISTMAS," over "RALPH", and it's sized for bold capital letters so it no longer runs off the sides.
* Names script 3.15.3: if a name's first turn was skipped because the break was running late (a slow website or a spoken name still downloading), the name is now said on its next turn. Before, it went up but was never said.

= 0.15.0 =
* Marquee Festive 2.18.0: new "Listen on Your Phone" button in Tonight's Show, on its own line under the radio station. Paste your PulseMesh link in Settings → Show details or Customize → Show Hours & Status; leave it empty and nothing changes. Optional QR code next to it on computers (phones just see the button). In English, Spanish and French.

= 0.14.6 =
* Names script 3.15.2: in the short break for 1 or 2 names, names no longer run into the announcer's closing line. The script counted more name spots than the short break's audio has (it allowed one second for the closing), so with "Names per break" under 6 the last turn landed on the closing. The short breaks now use exactly the spots they were made with, and with 2 names both are still said.

= 0.14.5 =
* Marquee Festive 2.17.0: new Box colors setting in Customize → Look: Classic mix, all red, all green or all blue, with any look.
* Names script 3.15.1: right after switching to a names break between songs, 1 or 2 names get the short break instead of the full one (they were repeated to fill it); a line that repeats in the log (like an FPP busy message) is written once with a count.

= 0.14.4 =
* New switch in Customize → Songs Page: Favorite Song Voting: show or hide just the Show Videos & Voting card on the home page; the songs page and voting keep working.
* The card's words now match what's on: videos, voting or both.
* Marquee Festive 2.16.4: Customize → Look tells you when your own Background photo is covering the look's picture.

= 0.14.3 =
* Marquee Festive 2.16.3: even, tighter spacing between all boxes and sections, on phones and computers, in all three looks.

= 0.14.1 =
* Marquee Festive 2.16.1: Christmas Village and Santa's North Pole are now exactly Classic with a different picture behind the page. Every box on every page has the same colored-bulb edge and snow on top, in all three looks, with no light strand covering the snow.

= 0.14.0 =
* New setting: Names each phone can send (1 to 5 an hour, 3 as before).
* Names break after every (1 to 6 songs) is now in Show Control and the Show Manager, to change on a busy night.
* Marquee Festive 2.16.0: the Win a Prize box in Make a Light Show has snow on top too.

= 0.13.3 =
* Marquee Festive 2.15.3: every box now has snow on top, including the Show Videos & Voting and Kids' Corner cards, the Fan Favorite Friday box and the donation box in Christmas Village and Santa's North Pole.

= 0.13.2 =
* Kids' picture maker: the picture can now be moved sideways and zoomed out, so a face near the edge of a photo can be centered in the circle.

= 0.13.1 =
* Marquee Festive 2.15.1: in Christmas Village and Santa's North Pole, Your Name in Lights no longer has a second picture (a dark box with another moon and lights down the sides) behind it.

= 0.13.0 =
* New kids' picture maker, all on the kid's phone: move and zoom so the face fills the circle, the background is cut away, and they pick Cartoon Me, Make Me an Elf, Snowman or Santa's Helper. They see how it will look on your screen before sending.
* Marquee Festive 2.15.0: the Look choices in Customize are picture cards.
* Setup home has a new "Your website's look and words" group that opens Customize right at the look, banner messages, tips and more.
* Marquee Festive: no more garland strands beside the section titles.
* New switches in Show Control and the Show Manager: Kids' pictures, the "Show on" banner, Make a Light Show, Coloring pages, Games and Guestbook.

= 0.12.9 =
* Coloring pages: the print page now has a “Back to Coloring Pages” button, opens in the same tab, and waits for the Print button instead of opening the print window right away. Its words follow the visitor's language.

= 0.12.8 =
* Song voting on phones: a long song name at the top of the Leaderboard no longer pushes Pick Your Favorite and the Leaderboard past the right edge of the screen.

= 0.12.7 =
* Marquee Festive 2.14.3: with a picture logo, the line under it no longer sits a little lower on the inner pages than on the home page.

= 0.12.6 =
* Marquee Festive 2.14.2: your logo (or show name) is the same size on every page, not smaller on the inner pages.

= 0.12.5 =
* Marquee Festive 2.14.1: square or tall logos no longer take up so much of the top of the page (they're kept to about half as tall as they are wide). Wide logos don't change.

= 0.12.4 =
* Marquee Festive 2.14.0: Christmas Village and Santa's North Pole now work exactly like Classic (one picture behind the whole page, the same header) on computers and phones. Your own Background photo (Customize → Header) now works with every look.

= 0.12.3 =
* Turning the language button on or off now clears your page cache (WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache, SiteGround), so cached pages don't keep showing the old button.

= 0.12.2 =
* Marquee Festive: on phones, Christmas Village and Santa's North Pole put the donation box and Stay Connected one under the other again (the donation box was cut off).

= 0.12.1 =
* New switch in Customize → Show: “Hide the “show on” banner”. The status banner then only shows when you cancel a night (and in the off season), and pops up by itself the moment you cancel.

= 0.12.0 =
* Your own words in every language: with the language button on, Customize has an extra box under each of your texts (banner messages, Before You Visit tips, titles, button words) for each other language. Visitors who pick that language see those words; leave a box empty to use your main wording.

= 0.11.3 =
* Marquee Festive: on phones, Christmas Village and Santa's North Pole no longer show a second copy of the picture behind the page while scrolling (seen on iPhones).

= 0.11.2 =
* Behind the Scenes and Before You Visit: a musical note is now one of the icons you can pick (Customize → Show Website).

= 0.11.1 =
* With a theme other than Marquee Festive, the Pick the Next Song, show video and Kids' Show Wall pop-ups could show black text with no background (when the theme or a page builder moves them out of the page). They now keep their own look wherever they end up.

= 0.11.0 =
* Language button for visitors: tick English, Español and/or Français in Settings → Website basics → Languages and a small button on your website lets each visitor switch. Their pick is remembered. The status sign, Kids' Corner, names form, dates and live updates all switch; words you typed yourself stay as you wrote them.
* Standard texts you saved unchanged in Customize now follow the site's language too (before, they stayed in English).

= 0.10.0 =
* Settings reorganized: Setup home (your next step, what's done, your show's connections), Website basics, Features & pages, Names in Lights in six steps, Remote Falcon, Artwork & Kids' Corner, Sharing & donations, Help. Same settings, same values.
* Kids' Corner: each part has its own switch (Your Name in Lights, Make a Light Show, the contest, Coloring Pages, Games), grouped under Kids' Corner in Settings → Features & pages.
* Kids' pictures on your screens (off unless you turn it on): kids can add a cartoon of themselves, or a real photo, to their name. You approve every picture in Show Control or the Show Manager first; a parent has to tick a box; pictures are deleted right after they're shown. Needs FPP 10+ and names script 3.15.
* Optional automatic check for kids' pictures with your own Google Cloud Vision key: a clean picture with one face and no words goes up without waiting for you; anything else waits, with the reason.
* Your own names break audio: set when the intro ends and the closing starts on your FPP (Content Setup → Marquee) and names are only said in between, never over your announcer. Names script 3.15.
* Spanish and French: the website, Kids' Corner and Marquee's settings show in the language picked in Settings → General → Site Language. No language buttons for visitors; English sites are unchanged.
* Two new looks for the Marquee Festive theme: Christmas Village and Santa's North Pole (Appearance → Customize → Show Website → Look). Classic stays the default.
* Song covers in Tonight's Playlist and Vote for Your Favorite Song: the artwork you set in Remote Falcon, or an album cover Marquee finds by song and artist (saved on your site, only when the song matches). Change any cover, or pick No cover, in Settings → Remote Falcon → Song covers. Turn covers or the automatic finding off there too.

= 0.9.6 =
* Show videos can be a YouTube link: paste it in the video's Video box. The card shows the YouTube picture and the video plays in YouTube's player in the pop-up. Handy when your website limits upload size.

= 0.9.5 =
* Check for updates now: a link under Marquee on the Plugins page asks GitHub right away, so a new version shows up at once instead of within 6 hours.
* With "Names break after every" set to more than 1 song, the names form tells kids about how many songs until their name goes up (instead of "after this song"), Show Control says when the next break is, and the phone buzz comes when the names break is actually next. Needs names script 3.13.

= 0.9.4 =
* Names script 3.12.1: a scrolling name always finishes within its turn. On Slow, a long message could outlast its turn; when it finished, FPP cleared the screen and wiped out the next name, so that name was said but never seen. Slow now uses the whole turn and never runs into the next name.

= 0.9.3 =
* Names break after every 1 to 6 songs (Settings → Names & FPP → card 1): names collect while your show plays and go up together after that many songs, so a busy night doesn't put a break between every song. If 6 names are waiting, the break comes sooner. Needs names script 3.12.

= 0.9.2 =
* Names script 3.11.1: when your website redirects the FPP (http to https, or with/without www), the names it showed, its setup check and its version were lost on the way, so the same name came back after every song and the setup panel never updated. The script now follows the redirect without losing anything, and uses the right address from then on.

= 0.9.1 =
* Names per break (Settings → Names & FPP → card 1): fewer names in a break, each up longer. At 3, every name gets twice the time, so scrolling messages move half as fast and are easier to read on small matrices. The names still fit the same part of your break audio; extra names go up in the next break. Needs names script 3.11.

= 0.9.0 =
* Names & FPP: a setup panel at the top shows each step (FPP connected, your screen, the names break, which playlist, a test name) and turns green by itself as your FPP reports in. "Show me" opens the right card.
* Pick your screen from a list: the FPP sends its Pixel Overlay Models (with their size), so there's nothing to type. A screen picked with no FPP address now uses this FPP instead of being dropped.
* Check again: reruns the FPP's setup check from the website. The check also reruns by itself when you change your screens or playlists.
* Send a test name: puts a name on your screens right away.
* No names break sequence needed: if your FPP has no names break playlist, Marquee makes a simple one (the show pauses, the names go up, with your names break audio if you built it). A names break playlist you already have is never changed. Settings → Names & FPP → "Make a simple names break for me".
* Names only during your show: when your FPP schedules more than one playlist, Marquee suggests your show playlist with a one-click button. Nothing is changed unless you click it.
* A tip when names would scroll too fast to read on a screen big enough to show them still.
* Use my own names break audio (Settings → Names & FPP → card 3): Marquee leaves the audio in your names break playlists alone and puts names up at your own timing.
* Put it in line: a test name goes in the queue like a kid's name (voice and all), for testing the names break from your computer.
* Names script 3.10.0 (in the Marquee FPP plugin):
  * The start of a names break is caught within a quarter second: checking in with your website and downloading spoken names happen in the background, and the break uses the names it already has instead of waiting on the internet.
  * A screen whose FPP is switched off or unplugged no longer delays every name (and Santa's voice) by several seconds: names go to all screens at once, and a screen that doesn't answer is skipped for a minute.
  * Spoken names are fetched as soon as they arrive, even before the show starts, so the first name isn't late.
  * A name running late skips its turn instead of two going up at once.
  * A name going round again (fewer names than turns) isn't said over the last one or over the outro.
  * A theme pointed at your regular names break playlist now uses the break audio's timing, so names stay in step with the announcer.
  * The setup check warns when a screen is set to the raw HDMI model (FB), which blanks your sequence while a name is up, and names the model to use instead.

= 0.8.6 =
* Pick the Next Song leaves out the songs ticked under "Leave out of song voting" (like your intro), the same as favorite song voting.

= 0.8.5 =
* Countdown: count down to Christmas, Halloween or a date you pick (with its own name, like New Year's Eve). Automatic picks Halloween when your last night is in August to October. Settings → Schedule → Countdown.
* Pick the Next Song: add your Remote Falcon viewer page (Settings → Connections → Remote Falcon) and Tonight's Show gets a "Pick the Next Song" button while the show is running. Visitors see your songs and vote or request right on your website; Remote Falcon's own rules (one pick each, queue size, location check) still apply.

= 0.8.4 =
* Names script 3.8.1: restarts itself with the new version when it's updated (by the Marquee FPP plugin or a new copy put on by hand), so there's nothing to restart after an update.
* Marquee FPP plugin: updating or reinstalling it on the FPP keeps your connection, so names keep going up without connecting again.

= 0.8.3 =
* Your screens: each screen now has Text (Automatic, Still or Scrolling), Size (Automatic to Fill the screen, or Custom with an exact font size) and Scroll speed. Automatic gives small pixel matrices (64 pixels tall or less, like a 40 x 10 seed matrix) one big line that scrolls across when it won't fit; TVs and projectors look the same as before. Needs names script 3.8.
* Kids' Corner: the Show Wall is now right on the Kids' Corner page, under the activities, instead of a third tab in Make a Light Show. Links to #show-wall still work. The Kids' Corner button on the home page says visitors can vote for the kids' shows while the contest is open.
* Kids' Show Wall on the home page: the newest approved contest shows with their hearts, and a "See all shows & vote" button. Tap one to watch it on the Kids' Corner. Off by default; turn it on in Customize → Kids' Corner.
* Publishing a contest entry or show video now clears your page cache, so it shows up for visitors right away.
* Behind the Lights: when you hide some tiles, the rest stay centered.
* Marquee FPP plugin: install "Marquee" from FPP's Plugin Manager, paste the connection code from Settings → Names & FPP, and it runs the names script for you. No files to upload, no Command Presets, and changes to your screens on the website reach the FPP by themselves.
* Names script 3.7: takes your screens and names break timing from the website on every check-in, restarts itself when its settings file changes, and won't run twice if both the plugin and a copy put on by hand are there.
* Get help: Marquee Support can run the setup check, set up the names break playlists again or restart the names script on your FPP during a support session. Each one shows in your chat.

= 0.8.2 =
* Get help from Marquee Support (Marquee → Get help): describe the problem and Marquee sends a support report (your setup without any keys or passwords). You can let Marquee Support sign in for 24 hours to fix it with you: they only get Marquee's pages and your media library, every setting they change is written into the chat in plain words, and you can end it any time. Chat on the page with pictures, email when the other side answers, and a live look at your FPP (status, playlists, screens, names script log, test names) through the names script.
* Names script 3.6.1: FPP 10.1 reports "playing media" even while a scheduled playlist is playing, so older scripts never put names up on FPP 10.1. The script now checks the playlist itself.
* Names script 3.6: shows its log and FPP status to Marquee Support while a support session is open, and checks in every 5 seconds during the session.
* Show me how: Connect your FPP, Connect Remote Falcon and Say each name out loud are now guided walkthroughs on the real Settings page (like the others), with every step: turning names on, the names break playlist, saving before downloading, FPP 10's UI level, starting the show as a playlist, and a test name. Steps follow the names mode you picked.
* Setup guide: Command Presets is under Status/Control.
* Names & FPP: the FPP walkthrough ends with "Start your show as a playlist" (on the FPP that runs the names script), and How it works says so too.
* Names script 3.5.1: when names are waiting but FPP isn't playing a playlist (FPP 10 shows "playing media" for audio or a single sequence), the log and the setup check say so plainly instead of waiting silently.
* Names & FPP setup: FPP 10 hides "Run Script" in Command Presets when the User Interface Level is Basic. The setup guide, the walkthrough and the help assistant now say to set it to Advanced first.

= 0.8.1 =
* Your show: shows your app icon and warns when it's too small (blurry on phones and in Google), with a link to change it.
* Behind the Lights: the radio tile shows your station from Settings when you leave its number empty.
* Google: the show's event info now includes a performer (your show), so Search Console stops reporting "Missing field performer".
* Google: the home page tells Google its one true address (canonical), so links with Facebook's ?fbclid=… tracking aren't treated as separate pages; the share link no longer copies those tracking bits. The event's street address no longer repeats the ZIP code or shouts in capitals, and the map point is written with sensible precision.

= 0.8.0 =
* Names form on iPhones: picking a spelling suggestion now fixes the word in the name box. The box no longer shows the name in capitals as you type or has a built-in letter limit (both stopped it); the 14-letter limit is checked when you send.
* Blocked names and words: see and undo the names you blocked, and add your own words (Settings → Names & FPP). The bad-word filter is always on.
* Messages kids can pick: write your own messages for "Pick your message" on the names form (up to 6, with NAME where the name goes), with a preview of how each looks on your screens. Settings → Names & FPP → 💬 Messages kids can pick.
* Names & FPP (renamed from "Your Name in Lights"): a "How it works" picture at the top, and a choice of how names go up: between songs in a names break, or during songs on a spare TV or projector (no extra sequence; names script 3.5).
* Show me how: guided walkthroughs on the Settings page for Sequence maker, Names break audio and Themed sequences. A pointer moves to each control with a spotlight and a short explanation, and the steps in xLights (Render All, FPP Connect) and on the FPP (File Manager, playlists) are shown as pictures. Plays by itself; pause, back and next any time.
* No timing to set: Sequence maker works out when the names go up (from your names break audio, or the Names timing track in your sequence, or your settings), writes it into every sequence it makes (moving the Name marks and the prop flashes to match), and "Use it" fills the numbers in for the theme.
* Sequence maker: Marquee makes your names break sequence and themed versions (Candy Cane Swirl, Snowfall, Rainbow Party… or describe your own with the AI) from your xLights layout, right in your browser. Download the .xsq, render it in xLights, upload the .fseq. The themed versions can be made from your own names break so they keep its music, timing and singing faces.
* Pick your show: each theme card kids tap shows an animated house in that theme's colors, or your own picture; the Classic card can have a picture too. Settings show each card as kids see it.
* Social posts: when you cancel tonight's show, Marquee posts it on your Facebook Page, Instagram and Threads (once a night, with your picture), and optionally "We're back on" if you undo it. Editable messages with fill-ins, a preview, Post it now, and a posting history. Posting runs in the background, and Show Control and the Show Manager show what was posted, plus "Copy the post for other sites".
* Traffic & parking alerts: one tap in Show Control or the Show Manager (Heavy traffic, Driveway blocked, Please keep moving, Parking full, or your own words) puts a strip at the top of every page of your website for 30 minutes to the rest of the night. Optionally a phone alert, and on your screens every 3 minutes (names script 3.5).
* Show Control: new look with a header showing tonight's status, a clock and quick actions; tiles for FPP, names, visitors, weather, social posts and phones getting alerts; Traffic & parking and Social posts cards; more stats (names said out loud, themed picks, social posts, traffic alerts, phone alerts, app installs).
* Themed sequences: kids pick the show their name goes up in (Settings → Names & FPP → Themes kids can pick). The names script (3.4) plays the theme the longest-waiting kid picked; same-theme names go up together.
* Need help? assistant on the Settings page: pick ChatGPT or Claude. It knows Marquee and already sees your setup and your FPP's setup check, so you don't have to explain it. Use your own API key, or your host can include it.
* Settings: one section at a time, Remote Falcon and Names & FPP (Your Name in Lights) as their own sections, step cards with status.
* Spoken names (optional): an ElevenLabs voice reads each name out loud as it goes up ("Merry Christmas, Emma!"). Set it up in Marquee → Settings → Names & FPP → "Say each name out loud": paste your key, load your voices, test one. Clips are saved, so a repeated name costs nothing. Optional "talking faces" effect moves your singing faces' mouths while a name is spoken. Speaking speed and "My voice is Santa" options. Clips are stereo so FPP plays them at the right speed. Needs marquee_names.py 3.1.3 and FPP 10 on your FPP.
* Spoken names are leveled to about -14 LUFS, the usual level of show songs.
* Names break audio (Settings → Names & FPP → "Names break audio"): your voice says an intro and an outro, music plays soft under the names, all leveled to song loudness. Also makes short breaks for 1 or 2 names (each said twice). The names script (3.3) downloads it and sets up the playlists by itself.
* "First name goes up at" and "Seconds per name" settings (set automatically by the break builder).
* Coloring pages: Remove takes a standard page out of the Settings list (into "Removed pages", where Restore brings it back).

= 0.7.11 =
* Coloring pages: Marquee → Settings → Artwork shows the pages that come with Marquee, each with a Show switch. With every page off and none of your own, the Coloring Pages door is hidden.

= 0.7.10 =
* "Only at the show": pick miles or km right next to the distance (Marquee → Settings → Features). Switching converts the number for you.

= 0.7.9 =
* Logo: Marquee → Settings shows your current logo, previews a new one as soon as you pick it, and has a Remove logo option.
* Settings and docs say clearly that Now Playing needs the Remote Falcon plugin installed on your FPP.

= 0.7.8 =
* Marquee → Settings → Location now shows your country (filled in by Find) and says where your weather and radar come from.
* Shows outside the US always get the Windy.com radar, even if a US radar station was left in the settings.

= 0.7.7 =
* Shows outside the US: a live radar map and a "View Full Weather Forecast" button from Windy.com, in °C and km/h for metric countries.
* "Only at the show" distance is set and shown in kilometres for metric countries.

= 0.7.6 =
* "Buy me a coffee" link on Marquee → Settings and in the Plugins list (admins only; visitors never see it).

= 0.7.5 =
* Instagram and YouTube links, next to Facebook and TikTok.
* Each social link has its own Show switch, in Marquee → Settings → Your show and in Appearance → Customize.

= 0.7.4 =
* Maintenance release to confirm automatic updates. No changes to how your site works.

= 0.7.3 =
* Updates work on shared hosting: when GitHub's hourly limit for your server is used up, Marquee reads the public release page instead.
* Plugins page shows when Marquee last checked for updates; Dashboard → Updates says why if a check failed.

= 0.7.2 =
* Admin messages and error logs say Marquee instead of the original show's name.

= 0.7.1 =
* Your Name in Lights: "Only at the show" – names can only be sent from phones within a distance you choose (the phone's location is checked and never saved).
* "Show owner" link at the bottom of every page, to the Show Manager.

= 0.7.0 =
* Show Manager: run show nights from your phone at yourshow.com/manage (cancel the show, names, contest entries, guestbook messages, alerts).
* New "Show helper" role for family and friends: Show Manager only, no other WordPress access.
* Setup wizard: "Your show's website is ready" screen and a setup checklist at the top of Marquee → Settings.
* Contest entries, show videos and Names in Lights now sit under the Marquee menu.
* Updates: new versions show up as normal WordPress updates.
* "Send feedback" link.

= 0.6.0 =
* Leave out of song voting: hide intros and announcements from Pick Your Favorite.
* Your Name in Lights for any show: marquee_names.py, a settings file to download, a setup guide, and the FPP setup check shown in Marquee → Settings.

= 0.5.0 =
* Light Lab: the yard sign shows your radio station; upload your own songs; Light Lab on/off switch.

= 0.4.1 =
* The guestbook shows on every Marquee site (no outside key needed).

= 0.4.0 =
* Artwork: your own house coloring page, extra coloring pages and door pictures. Coloring pages print your show's name or logo.

= 0.3.0 =
* Every show section is a block and a shortcode; works with any theme. "Make my show pages" in the wizard.

= 0.2.1 =
* Safe to install in any order with the festive theme.

= 0.1.0 =
* First version: setup wizard, Remote Falcon connection.
