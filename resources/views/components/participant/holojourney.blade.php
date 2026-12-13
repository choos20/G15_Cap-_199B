@props(['payload'])

@once
    <link rel="stylesheet" href="@versionedAsset('css/participant-holojourney.css')">
    <script src="@versionedAsset('js/participant-holojourney.js')" defer></script>
@endonce

<section class="ph-holojourney" aria-labelledby="ph-holojourney-title">
    <div class="ph-holojourney-head">
        <div>
            <div class="ph-holojourney-eyebrow">PERSONAL IMPACT STUDIO</div>
            <h2 id="ph-holojourney-title">Your participation</h2>
            <p>See your community involvement from a new perspective.</p>
        </div>
        <button class="ph-holojourney-plain" id="settings" type="button">⚙ Customize</button>
    </div>

    <div class="modebar" role="group" aria-label="Visualization mode">
        <button data-mode="2d" type="button">▥ <span>2D chart</span></button>
        <button data-mode="journey" type="button">▥ <span>HoloJourney</span></button>
        <button data-mode="tree" type="button">♧ <span>HoloTree</span></button>
        <button data-mode="universe" type="button">◎ <span>HoloUniverse</span></button>
    </div>

    <div class="ph-holojourney-stats">
        <span><strong>{{ collect($payload['months'])->sum('count') }}</strong><small>Activities attended</small></span>
        <span><strong>{{ collect($payload['months'])->where('count', '>', 0)->count() }} / 6</strong><small>Active months</small></span>
        <span class="ph-holojourney-period">{{ collect($payload['months'])->first()['label'] ?? 'Last' }} – {{ collect($payload['months'])->last()['label'] ?? '6 months' }} {{ now()->year }}</span>
    </div>

    <div class="stage ph-holo-stage" id="stage">
        <div class="stagetop"><span><i class="liveDot"></i><span id="viewtitle">HOLOJOURNEY</span></span><span id="angle">EMERALD HOLOGRAM</span></div>
        <div class="canvaswrap"><canvas aria-label="Interactive participation visualization" id="scene" tabindex="0"></canvas><div class="scenelegend" id="sceneLegend"><span><i></i> Verified attendance</span><button id="beaconLegend" type="button"><i></i> Upcoming</button></div></div>
        <div class="toolbar"><div class="fullscreen-modes" role="group" aria-label="Switch visualization"><button data-mode="2d" type="button">2D chart</button><button data-mode="journey" type="button">HoloJourney</button><button data-mode="tree" type="button">HoloTree</button><button data-mode="universe" type="button">HoloUniverse</button></div><div class="controls"><button aria-pressed="false" id="rotate" type="button">▷ Rotate</button><button aria-pressed="true" id="effects" type="button">✧ Effects on</button><button aria-label="Zoom out" id="minus" type="button">−</button><button aria-label="Zoom in" id="plus" type="button">+</button><button aria-pressed="false" id="explode" type="button">▤ Floors</button><button id="reset" type="button">↺ Reset</button><button id="full" type="button">⛶ Expand</button><button id="export" title="Export current chart as PNG" type="button">↓ PNG</button></div><span class="hint" id="hint">Drag to orbit · click to explore</span></div>
    </div>

    <div aria-label="Select a month" class="months" id="months"></div>
    <div class="detail"><div class="detailicon" id="detailicon">◎</div><div class="detailcopy"><b id="detailtitle">Your journey so far</b><p id="detailtext">Select a month to inspect your participation.</p><div id="records"></div></div><button hidden id="clear" type="button">Clear</button></div>

    <section class="achievement-section" aria-labelledby="ph-holo-achievements-title"><div class="sectionhead"><div><h2 id="ph-holo-achievements-title">Participation milestones</h2><p>Virtual achievements · selected period</p></div><small id="achievement-count"></small></div><div class="milestone-track"><span id="milestone-progress"></span></div><div class="awards" id="awards"></div><div class="achievement-note">Personal milestones only. These are not official CELP awards or certificates.</div></section>

    <dialog class="settings-dialog" id="infoDialog"><div class="dialog-head"><div><h2 id="infoTitle">Participation details</h2><p id="infoSub">ProjectLink · Personal impact</p></div><button aria-label="Close details" class="ph-holojourney-plain" id="infoClose" type="button">✕</button></div><div class="dialog-body" id="infoBody"></div><div class="dialog-foot" style="justify-content:flex-end"><button class="primary" id="infoDone" type="button">Done</button></div></dialog>
    <dialog class="settings-dialog" id="preferences"><div class="dialog-head"><div><h2>Customize your hologram</h2><p>Make your participation experience your own.</p></div><button aria-label="Close settings" class="ph-holojourney-plain" id="closeSettings" type="button">✕</button></div><div class="dialog-body"><section><h3>Color theme</h3><div class="themegrid" id="themes"></div></section><section><h3>Seasonal atmosphere</h3><div class="seasonrow" id="seasons"></div></section><label class="rangefield">Glow intensity <output id="glowval">75%</output><input id="glow" max="100" min="0" step="5" type="range"></label><label class="rangefield">Animation speed <output id="speedval">1×</output><input id="speed" max="2" min="0.5" step="0.25" type="range"></label><div class="switches"><label><input id="particles" type="checkbox"> Floating particles</label><label><input id="waves" type="checkbox"> Energy rings</label><label><input id="lighting" type="checkbox"> Dynamic lighting</label><label><input id="auto" type="checkbox"> Auto rotation</label><label><input id="upcoming" type="checkbox"> Upcoming beacon</label><label><input id="motion" type="checkbox"> Visual effects</label></div><p class="ph-holojourney-settings-note">Preferences are saved for this participant account on this device.</p></div><div class="dialog-foot"><button class="ph-holojourney-plain" id="defaults" type="button">Restore defaults</button><button class="primary" id="done" type="button">Done</button></div></dialog>

    <script type="application/json" id="holojourney-data">@json($payload)</script>
</section>
