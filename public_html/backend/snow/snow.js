/* =====================================================================
   Winter snow + snow plough truck  (__TT_DOMAIN__)
   Same script as the cleaned exyusubs version (27.11.2026), with a new
   truck picture: the dump body says TRACKER.
   FIX: the truck now really pushes the snow off the screen (before it drove
   over the flakes and left them lying).
   - everything is inside one closure (no global variables that could
     clash with other site scripts: speed, offset, sizes, colour...)
   - uses addEventListener instead of overwriting window.onload /
     onscroll / onresize / document.onmousemove (other scripts keep working)
   - no string code in setTimeout / setInterval
   - flake list is cleaned up, so the page does not get slower over time
   - pauses while the browser tab is hidden
   - respects "reduce motion" in the operating system
   - fewer flakes on phones
   ===================================================================== */
(function () {
    "use strict";

    // ---------- settings ----------
    var speed  = 25;          // lower number = faster
    var flakes = 60;          // flakes falling at a time (desktop)
    var untidy = 4;           // how often the truck cleans up (higher = less often)
    var sizes  = 14;          // max flake size in px
    var colour = "#f5f5f5";   // flake colour
    var PLOW   = "data:image/png;base64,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";
    var PLOW_W = 144;         // truck image width in px
    var BLADE  = 24;          // width of the plough blade at the front (left) of the picture

    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) { return; }
    if (window.innerWidth && window.innerWidth < 700) { flakes = 30; }

    var chars = [8727, 10016, 10033, 10035, 10036, 10037, 10038, 10042, 10043, 10044, 10045,
                 10046, 10051, 10052, 10053, 10054, 10055, 10056, 10057, 10058, 10059];

    var box, plow;
    var list = [];            // active flakes
    var counter = 0;          // used to pick the next flake character
    var swide = 480, shigh = 320;
    var offset = 0, tidying = false, drift = 0, hasFocus = true;

    function setSize() {
        var w = window.innerWidth  || document.documentElement.clientWidth;
        var h = window.innerHeight || document.documentElement.clientHeight;
        if (w && h && hasFocus) { swide = w; shigh = h; }
        if (box) { box.style.height = shigh + "px"; }
    }

    function addFlake(startY) {
        counter++;
        offset++;
        var fs = Math.floor(sizes * (0.25 + 0.75 * Math.random()));
        var f = {
            fs: fs,
            dx: Math.random(),
            am: 8 + Math.random() * sizes * 0.75,
            dy: 1 + Math.random() * 2,
            x:  Math.random() * (swide - fs),
            y:  startY - fs,
            state: "falling",
            el: document.createElement("div")
        };
        var st = f.el.style;
        f.el.textContent = String.fromCharCode(chars[counter % chars.length]);
        st.position   = "absolute";
        st.color      = colour;
        st.textShadow = colour + " 0 0 2px";
        st.font       = fs + "px sans-serif";
        st.lineHeight = fs + "px";
        st.top        = f.y + "px";
        st.left       = f.x + "px";
        box.appendChild(f.el);
        list.push(f);
    }

    function removeFlake(f) {
        if (f.el && f.el.parentNode) { f.el.parentNode.removeChild(f.el); }
        f.el = null;
    }

    function step() {
        if (document.hidden) { return; }
        var falling = 0;
        for (var i = 0; i < list.length; i++) {
            var f = list[i];
            if (!f.el || f.state === "tidying") { continue; }
            if (f.y > shigh || f.x > swide || f.x < -f.fs) {
                if (offset > 0) { offset--; }
                removeFlake(f);
            } else if (f.y + offset / flakes < shigh - 0.7 * f.fs) {
                f.y  += f.dy;
                f.dx += 0.02 + Math.random() / 20;
                f.x  += drift;
                f.el.style.top  = f.y + "px";
                f.el.style.left = (f.x + f.am * Math.sin(f.dx)) + "px";
            } else if (f.state === "falling") {
                f.state = "landed";
            }
            if (f.el && f.state === "falling") { falling++; }
        }
        // drop removed flakes from the list (keeps the loop short)
        if (list.length > flakes * 2) {
            list = list.filter(function (f) { return !!f.el; });
        }
        if (falling < flakes) { addFlake(0); }
        if (offset > untidy * flakes && !tidying && Math.random() < 0.05) { tidy(); }
    }

    function tidy() {
        tidying = true;
        var x;
        for (x = swide; x >= -(PLOW_W + 2); x -= 3) {
            (function (px) { setTimeout(function () { plough(px); }, speed * (swide - px)); })(x);
        }
        setTimeout(function () { tidying = false; offset = 0; }, speed * (swide - x));
    }

    function plough(x) {
        plow.style.left = x + "px";
        for (var i = 0; i < list.length; i++) {
            var f = list[i];
            if (!f.el || f.state === "falling") { continue; }
            var p = f.x + f.fs + f.am * Math.sin(f.dx) - f.dy;
            if (p < 0) {
                removeFlake(f);
            } else if (p > x - 2 && p < x + BLADE) {
                // under the blade: the flake is pushed along in front of the truck
                // (before it was moved only 2 px while the truck drove 3 px, so the
                // truck drove over the snow and left it lying there)
                f.state = "tidying";
                f.x -= (p - x) + 2;
                if (Math.random() < 0.1 && f.y > shigh - 3 * f.fs) {
                    f.y--;
                    f.el.style.top = f.y + "px";
                }
                f.el.style.left = (f.x + f.am * Math.sin(f.dx)) + "px";
            } else if (p > x + PLOW_W && f.y < shigh - 0.7 * f.fs) {
                f.y  += f.dy;
                f.dx += 0.02 + Math.random() / 10;
                f.el.style.top  = f.y + "px";
                f.el.style.left = (f.x + f.am * Math.sin(f.dx)) + "px";
            }
        }
    }

    function start() {
        if (!document.body) { return; }

        box = document.createElement("div");
        box.setAttribute("aria-hidden", "true");
        box.style.cssText = "position:fixed;bottom:0;left:0;width:100%;overflow:hidden;"
                          + "background:transparent;pointer-events:none;z-index:999;";
        document.body.insertBefore(box, document.body.firstChild);
        setSize();

        plow = document.createElement("img");
        plow.src = PLOW;
        plow.alt = "";
        plow.style.cssText = "position:absolute;bottom:0;left:-" + PLOW_W + "px;z-index:9999;overflow:hidden;";
        box.appendChild(plow);

        for (var i = 0; i < flakes; i++) { addFlake(Math.random() * shigh * 3 / 4); }
        offset = 0;

        window.addEventListener("resize", setSize);
        window.addEventListener("focus", function () { hasFocus = true; });
        window.addEventListener("blur",  function () { hasFocus = false; });
        document.addEventListener("mousemove", function (e) {
            drift = hasFocus ? Math.floor(-1 + 3 * e.clientX / swide) : 0;
        });

        setInterval(step, speed);
    }

    if (document.readyState === "complete") { start(); }
    else { window.addEventListener("load", start); }
})();
