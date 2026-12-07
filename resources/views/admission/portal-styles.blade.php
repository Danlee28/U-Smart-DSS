<style>
    body{background:#e9ebed!important}
    .wrap>.success{position:fixed;z-index:1100;top:calc(var(--admission-header-height, 0px) + 10px);left:50%;transform:translateX(-50%);width:min(620px,calc(100vw - 28px));margin:0;padding:11px 15px;border:1px solid #a7d8b2;border-radius:9px;box-shadow:0 8px 24px #17233424;animation:portal-notice-in .2s ease-out}
    .wrap>.success.error{background:#fff1f2;border-color:#fecdd3;color:#9f1239}
    @keyframes portal-notice-in{from{opacity:0;translate:0 -8px}to{opacity:1;translate:0 0}}
    .wrap{max-width:1280px;margin:14px auto;padding:0 16px}
    .card{padding:14px;margin-bottom:12px;border-radius:9px}
    .admission-workspace{--admission-forest:#14532d;--admission-green:#16803c;--admission-mint:#edf7ef;--admission-border:#d8e7da}
    .admission-welcome{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:4px 0 12px;padding:17px 19px;border:1px solid #cce2d0;border-left:4px solid var(--admission-green);border-radius:10px;background:#fff;box-shadow:0 3px 10px #1723340a}
    .admission-welcome h2{margin:2px 0 4px;font-size:21px;letter-spacing:-.02em;color:var(--admission-forest)}
    .admission-welcome p{max-width:680px;margin:0;color:#536b5b;font-size:13px;line-height:1.45}
    .admission-eyebrow{font-size:10px;font-weight:800;letter-spacing:.13em;color:var(--admission-green)}
    .admission-welcome .btn{flex:none;padding:8px 12px;border-radius:7px;box-shadow:0 2px 5px #14532d14}
    .admission-workspace .analytics-card,.admission-workspace .admission-queue,.admission-workspace .applicant-records-card{border:1px solid var(--admission-border);border-radius:13px;box-shadow:0 5px 18px #14532d08}
    .admission-workspace .analytics-card{border-top:3px solid var(--admission-green)}
    .admission-workspace .admission-queue{border-left:4px solid var(--admission-green);background:#fff}
    .admission-workspace .records-heading{margin-bottom:14px}
    .admission-workspace .records-heading h2{font-size:19px;letter-spacing:-.01em}
    .admission-workspace .applicant-tools{padding:9px;background:#f6faf6;border:1px solid #e3eee4;border-radius:8px}
    .admission-workspace .applicant-tools input,.admission-workspace .applicant-tools select{min-height:36px}
    .admission-workspace .applicant-count{font-size:12px;font-weight:700;color:#52685a}
    .admission-workspace .admission-workflow-list{gap:12px}
    .admission-workspace .applicant-workflow{border:1px solid #dce9de;border-radius:12px;box-shadow:0 3px 12px #14532d08;transition:border-color .15s,box-shadow .15s}
    .admission-workspace .applicant-workflow[open],.admission-workspace .applicant-workflow:hover{border-color:#9cc9a4;box-shadow:0 7px 20px #14532d10}
    .admission-workspace .applicant-workflow-details>summary{padding:12px 14px;gap:10px;background:#fff}
    .admission-workspace .workflow-summary>div:first-child b{font-size:15px;color:#1d3525}
    .admission-workspace .workflow-summary-tags .pill{border:1px solid #dbeadd;background:#f1f8f2;color:#355b3e;font-size:11px}
    .admission-workspace .workflow-open-label{padding:7px 10px;border:1px solid #cde3d0;border-radius:7px;background:#eff8f0;color:#14532d}
    .admission-workspace .workflow-content{padding:13px;background:#fff}
    .admission-workspace .review-stepper button{min-height:36px;border-radius:7px;font-size:12px}
    .admission-workspace .admission-review-step{padding:12px;border:1px solid #e1ece2;border-radius:8px;background:#fcfefc}
    .admission-workspace .admission-review-step h3{font-size:16px;color:#14532d}
    .admission-workspace .record-action{gap:9px;padding:13px;border-color:#e1ece2;border-radius:9px;background:#f7faf7}
    .admission-workspace .record-action label{margin:2px 0;font-size:12px;color:#45584a}
    .admission-workspace .record-action input,.admission-workspace .record-action select{min-height:39px}
    .admission-workspace .record-action button{min-height:39px}
    .admission-workspace .workflow-nav{padding-top:12px;border-top:1px solid #e7efe8}
    .admission-workspace .permit-card{border-color:#e1ece2;border-radius:11px;background:#fbfdfb}
    .admission-workspace .permit-card-heading h3{font-size:15px}
    .admission-workspace .queue-empty{padding:18px;text-align:center;border:1px dashed #cbdccf;background:#f8fbf8}
    .admission-workspace :focus-visible{outline:3px solid #22c55e66;outline-offset:2px}
    /* Admission operations workspace refresh */
    .admission-workspace{--surface:#fff;--canvas:#e9ebed;color:#26352c}
    :root{--admission-header-height:62px}
    body:has(.admission-workspace)>header{position:sticky!important;top:0!important;z-index:1000;min-height:var(--admission-header-height);box-shadow:0 3px 12px #10271930}
    .admission-workspace{display:grid;grid-template-columns:218px minmax(0,1fr);align-items:start;gap:16px}
    .admission-sidebar{position:sticky;top:calc(var(--admission-header-height) + 14px);align-self:start;max-height:calc(100vh - var(--admission-header-height) - 28px);overflow-y:auto;padding:14px 11px;background:#fff;border:1px solid #d9e2dc;border-radius:11px;box-shadow:0 3px 12px #1723340b;scrollbar-width:thin;z-index:30}
    .admission-sidebar-brand{display:flex;align-items:center;gap:10px;padding:4px 7px 14px;border-bottom:1px solid #edf0ed}
    .admission-sidebar-mark{display:grid;place-items:center;width:34px;height:34px;border-radius:9px;background:#176a38;color:#fff;font-weight:800}
    .admission-sidebar-brand div{display:grid;gap:1px}.admission-sidebar-brand b{color:#193c27;font-size:13px}.admission-sidebar-brand small{color:#7a887e;font-size:10px}
    .admission-sidebar-nav{display:grid;gap:4px;padding-top:12px}
    .admission-nav-label{padding:3px 9px;color:#849188;font-size:9px;font-weight:800;letter-spacing:.12em}
    .admission-nav-label-tools{margin-top:13px}
    .admission-sidebar-nav>a{display:flex;align-items:center;justify-content:space-between;gap:8px;min-height:37px;padding:8px 9px;border-radius:7px;color:#435449;font-size:12px;font-weight:650;text-decoration:none;transition:background .15s,color .15s}
    .admission-sidebar-nav>a:hover,.admission-sidebar-nav>a:focus-visible{background:#edf6ef;color:#14532d}
    .admission-sidebar-nav>a>span:not(.admission-dss-icon){display:grid;place-items:center;min-width:20px;height:20px;padding:0 5px;border-radius:10px;background:#f0f3f0;color:#536258;font-size:10px}
    .admission-sidebar-nav>a.admission-dss-link{justify-content:flex-start;margin-top:3px;background:#176a38;color:white;box-shadow:0 2px 5px #14532d20}
    .admission-sidebar-nav>a.admission-dss-link:hover{background:#14532d;color:#fff}
    .admission-dss-icon{display:grid;place-items:center;width:20px;height:20px;border-radius:5px;background:#ffffff24;font-size:13px}
    .admission-main-content{min-width:0}
    .admission-mobile-menu{display:none}
    .admission-workspace [id]{scroll-margin-top:calc(var(--admission-header-height) + 14px)}
    .admission-workspace .applicant-table thead th{position:static!important;top:auto!important}
    .admission-main-content>.card{background:#fff;border:1px solid #d9dfe1;border-radius:11px;box-shadow:0 2px 9px #192b1c0a}
    .admission-main-content>.card>h2{font-size:17px;margin-bottom:7px;color:#183d28}
    .admission-main-content>.card>h3{font-size:13px;margin:13px 0 6px;color:#405248}
    .admission-main-content>.card>.muted{font-size:12px;line-height:1.45}
    .admission-workspace .stats{grid-template-columns:repeat(auto-fit,minmax(125px,1fr));gap:8px;margin-top:9px}
    .admission-workspace .stat{min-height:66px;padding:10px 11px;background:#f5f7f6;border:1px solid #e5e9e7;border-radius:8px;color:#59685f;font-size:11px;line-height:1.35}
    .admission-workspace .stat b{font-size:20px;color:#185b32;margin-bottom:3px}
    .admission-welcome{position:relative;overflow:hidden;margin:2px 0 12px;padding:19px 22px;border:1px solid #cbd9ce;border-left:4px solid #16803c;border-radius:11px;background:linear-gradient(110deg,#fff 0%,#f5f8f5 75%,#edf5ef 100%);box-shadow:0 3px 10px #192b1c0a}
    .admission-welcome:after{content:"";position:absolute;right:170px;top:-70px;width:190px;height:190px;border:1px solid #16803c12;border-radius:50%;pointer-events:none}
    .admission-welcome h2{font-size:22px;color:#173d27}
    .admission-welcome p{font-size:12px;color:#607066}
    .admission-welcome{display:flex!important;align-items:center!important}
    .admission-welcome>div{min-width:0}
    .admission-workspace .role-dss{border-top:3px solid #6a9e76!important}
    .admission-workspace .role-dss>.records-heading{align-items:center}
    .admission-workspace .dss-notification-heading{margin-top:11px;padding-top:10px;border-top:1px solid #edf0ed}
    .admission-workspace .dss-notification-list{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
    .admission-workspace .dss-notification{grid-template-columns:72px 1fr;gap:8px;padding:9px;border-radius:7px;font-size:12px}
    .admission-workspace .dss-notification p{font-size:11px;line-height:1.4}
    .admission-workspace .dss-insights{gap:8px;margin-top:10px}
    .admission-workspace .dss-insight{padding:10px;background:#f7f8f7;border-color:#e5e9e6}
    .admission-workspace .dss-insight h3{font-size:12px;margin:0 0 4px}
    .admission-workspace .dss-insight p{font-size:11px;line-height:1.4}
    .admission-workspace .modern-analytics-heading{padding:2px 1px}
    .admission-workspace .analytics-chip{border:1px solid #d8e5da;background:#f1f6f2;color:#326341;padding:4px 8px;font-size:10px}
    .admission-workspace .modern-chart-card h3{font-size:14px}
    .admission-workspace .analytics-kpi small{font-size:10px}
    .admission-workspace .admission-queue{border-left:3px solid #d09936;background:#fff}
    .admission-workspace .records-heading{align-items:center;margin-bottom:10px}
    .admission-workspace .records-heading h2{font-size:17px;color:#183d28}
    .admission-workspace .records-heading .muted{margin:3px 0 0;font-size:11px}
    .admission-workspace .permit-card{padding:11px;border-radius:8px;background:#fafbfa}
    .admission-workspace .permit-review-form{gap:7px}
    .admission-workspace .permit-review-form input,.admission-workspace .permit-review-form select{min-height:34px;padding:6px 8px;font-size:12px}
    .admission-workspace .permit-review-form button{min-height:34px;padding:7px 10px;font-size:12px}
    .admission-workspace .applicant-records-card{padding:14px;background:#fff}
    .admission-workspace .applicant-tools{grid-template-columns:minmax(220px,1fr) minmax(180px,240px) auto;gap:7px;padding:8px;background:#f5f7f6;border-color:#e4e9e6}
    .admission-workspace .applicant-tools input,.admission-workspace .applicant-tools select{min-height:35px;padding:6px 9px;font-size:12px}
    .admission-workspace .applicant-workflow{border-color:#e1e6e3;border-radius:9px;box-shadow:0 1px 4px #17233408}
    .admission-workspace .applicant-workflow-details>summary{padding:11px 13px}
    .admission-workspace .workflow-summary>div:first-child b{font-size:13px}
    .admission-workspace .workflow-summary>div:first-child .muted{font-size:10px}
    .admission-workspace .workflow-summary-tags{gap:4px}
    .admission-workspace .workflow-summary-tags .pill{padding:3px 7px;font-size:10px}
    .admission-workspace .workflow-open-label{padding:6px 8px;font-size:10px}
    .admission-workspace .workflow-content{padding:11px;background:#fbfcfb}
    .admission-workspace .review-stepper{gap:6px;margin-bottom:10px}
    .admission-workspace .review-stepper button{min-height:33px;padding:6px 8px}
    .admission-workspace .admission-review-step h3{font-size:14px;margin:2px 0 5px}
    .admission-workspace .admission-review-step>.muted{font-size:11px}
    .admission-workspace .record-action{padding:10px;gap:7px}
    .admission-workspace .record-action input,.admission-workspace .record-action select{min-height:34px;padding:6px 8px;font-size:12px}
    .admission-workspace .record-action button{min-height:34px;padding:7px 9px;font-size:11px}
    .admission-workspace .requirement-review-preview{margin:9px 0;max-width:560px;border:1px solid #e1e8e2;border-radius:8px;overflow:hidden;background:#f4f7f4}.admission-workspace .requirement-review-preview img{display:block;max-width:100%;max-height:320px;object-fit:contain;margin:auto}.admission-workspace .requirement-review-preview iframe{display:block;width:100%;height:360px;border:0;background:#fff}.admission-workspace .workflow-document{grid-template-columns:minmax(0,1fr) minmax(220px,.8fr);gap:9px;padding:9px;margin:7px 0}
    .admission-workspace .workflow-nav button{min-height:34px;padding:7px 10px;font-size:11px}
    @media(max-width:900px){.admission-workspace{grid-template-columns:190px minmax(0,1fr);gap:12px}.admission-sidebar{padding:11px 8px}}
    @media(max-width:800px){.admission-workspace .dss-notification-list{grid-template-columns:1fr}.admission-workspace .applicant-tools{grid-template-columns:1fr}.admission-workspace .workflow-summary{align-items:flex-start;flex-direction:column}.admission-workspace .workflow-summary>div:first-child{min-width:0}.admission-workspace .workflow-document{grid-template-columns:1fr}}
    @media(max-width:700px){:root{--admission-header-height:68px}body:has(.admission-workspace)>header{padding:10px 14px;gap:8px}body:has(.admission-workspace)>header h1{font-size:14px}body:has(.admission-workspace)>header>div{font-size:11px}body:has(.admission-workspace)>header button{padding:6px 8px;font-size:11px}.admission-workspace{grid-template-columns:minmax(0,1fr);gap:10px}.admission-sidebar{top:calc(var(--admission-header-height) + 6px);max-height:none;overflow:visible;display:grid;grid-template-columns:1fr auto;align-items:center;padding:8px 10px}.admission-sidebar-brand{padding:0;border:0}.admission-sidebar-brand small{display:none}.admission-mobile-menu{display:inline-flex;align-items:center;gap:6px;min-height:34px;padding:6px 10px;background:#eff6f0;color:#14532d;border:1px solid #dbe8dd;box-shadow:none;font-size:12px}.admission-sidebar-nav{display:none;grid-column:1/-1;padding-top:8px}.admission-sidebar.is-open .admission-sidebar-nav{display:grid}.admission-sidebar-nav>a{min-height:35px}.admission-welcome{align-items:flex-start;flex-direction:column;padding:14px}.admission-welcome h2{font-size:19px}.admission-workspace .applicant-records-card{padding:12px}.admission-workspace .applicant-workflow-details>summary{padding:11px}.admission-workspace .workflow-content{padding:10px}.admission-workspace .admission-review-step{padding:10px}}
</style>
