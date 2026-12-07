<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>U-SMART DSS | Sign in</title>
<style>
:root{--green:#176b3a;--deep:#104b2b;--pale:#eaf3ed;--ink:#1c2b21;--muted:#637269;--line:#d6e0d8;--white:#fff}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:#f0f2f5;color:var(--ink);font:15px Arial,Helvetica,sans-serif}.layout{max-width:1040px;min-height:100vh;margin:auto;padding:48px 24px;display:grid;grid-template-columns:1.15fr .85fr;gap:64px;align-items:center}.intro h1{color:var(--green);font-size:54px;letter-spacing:-2px;margin:0 0 12px}.intro p{font-size:23px;line-height:1.4;margin:0;max-width:500px}.auth{width:100%;max-width:410px;margin-left:auto}.card{background:var(--white);padding:20px;border-radius:10px;box-shadow:0 4px 16px #1c33231a}.card h2{font-size:20px;text-align:center;margin:0 0 16px}.field{margin-bottom:12px}label{display:block;font-size:13px;font-weight:700;margin:0 0 6px}input,select{width:100%;height:48px;border:1px solid #ccd4ce;border-radius:6px;padding:0 13px;font:16px Arial,sans-serif;background:white;color:var(--ink)}input:focus,select:focus{outline:2px solid #27804c55;border-color:var(--green)}button{width:100%;height:48px;border:0;border-radius:6px;background:var(--green);color:white;font-size:18px;font-weight:700;cursor:pointer}button:hover{background:var(--deep)}.signin{margin-top:4px}.divider{height:1px;background:#e2e5e2;margin:18px 0}.create-toggle{display:block;width:max-content;margin:0 auto;background:#e6f0e9;color:var(--deep);font-size:15px;padding:0 18px}.create-toggle:hover{background:#d8e9dd}.register{display:none;margin-top:16px}.register.open{display:block}.register h2{text-align:left}.register p,.muted{color:var(--muted);font-size:13px;line-height:1.5}.register button{font-size:16px}.privacy{max-height:170px;overflow-y:auto;padding:12px 13px;margin:12px 0;background:#f7f9f7;border:1px solid var(--line);border-radius:7px;font-size:12px!important;line-height:1.55;overscroll-behavior:contain;scrollbar-color:#9bad9f #e8eee9;scrollbar-width:thin}.privacy p{margin:8px 0;color:var(--muted);font-size:12px;line-height:1.55}.privacy p:last-child{margin-bottom:2px}.notice{padding:12px 14px;border-radius:7px;margin-bottom:12px;background:#e7f5eb;color:#155b32}.error{background:#fff0f0;color:#a52626}.hint{text-align:center;color:var(--muted);font-size:12px;margin:14px 4px 0}.error-list{margin:0;padding-left:18px}@media(max-width:760px){.layout{grid-template-columns:1fr;gap:24px;align-content:center;padding:32px 18px}.intro{text-align:center}.intro h1{font-size:43px}.intro p{font-size:18px;margin:auto}.auth{margin:0 auto}.card{padding:18px}}@media(max-width:420px){.layout{padding:24px 12px}.intro h1{font-size:37px}.intro p{font-size:16px}}
 .notice[role="status"],.notice[role="alert"]{position:fixed;top:18px;right:18px;z-index:3000;width:min(420px,calc(100vw - 36px));box-shadow:0 12px 34px #10201635;animation:notice-in .22s ease-out}@keyframes notice-in{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}@media(max-width:600px){.notice[role="status"],.notice[role="alert"]{top:10px;right:10px;width:calc(100vw - 20px)}}.signin-brand{display:flex;align-items:center;gap:18px;margin:0 0 18px}.signin-logo-frame{display:grid;place-items:center;flex:0 0 122px;width:122px;height:146px;padding:8px;background:linear-gradient(145deg,#fff,#f5faf6);border:1px solid #d6e0d8;border-radius:16px;box-shadow:0 8px 22px #14532d18}.qsu-brand-logo{display:block;width:100%;height:100%;object-fit:contain}.brand-school{display:block;margin-bottom:7px;color:var(--muted);font-size:11px;font-weight:800;letter-spacing:.12em}.signin-brand-copy h1{margin:0}.intro h1{margin-top:0}@media(max-width:760px){.signin-brand{justify-content:center;text-align:left}.signin-logo-frame{flex-basis:104px;width:104px;height:126px}}@media(max-width:420px){.signin-brand{gap:12px}.signin-logo-frame{flex-basis:82px;width:82px;height:102px;padding:5px;border-radius:12px}.brand-school{font-size:9px}.signin-brand-copy h1{font-size:32px;letter-spacing:-1px}}html{-webkit-text-size-adjust:100%;text-size-adjust:100%}button:focus,a:focus,input:focus,select:focus,textarea:focus{outline:3px solid #6754e880;outline-offset:2px}@supports selector(:focus-visible){button:focus:not(:focus-visible),a:focus:not(:focus-visible),input:focus:not(:focus-visible),select:focus:not(:focus-visible),textarea:focus:not(:focus-visible){outline:none}}</style>
</head>
<body>
<main class="layout">
<section class="intro"><div class="signin-brand"><div class="signin-logo-frame"><img class="qsu-brand-logo" src="{{ asset('images/qsu-logo.webp') }}" alt="Quirino State University seal"></div><div class="signin-brand-copy"><span class="brand-school">QUIRINO STATE UNIVERSITY</span><h1>U-SMART DSS</h1></div></div></section>
<section class="auth" id="login" aria-label="Account access" tabindex="-1">
@if(session('success'))<div class="notice" role="status" aria-live="polite">{{session('success')}}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><ul class="error-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><h2>Sign in to U-SMART DSS</h2><form method="post" action="{{ route('login') }}">@csrf
<div class="field"><label for="login-role">Sign in as</label><select id="login-role" name="role" required><option value="student" @selected(old('role')==='student')>Student / Applicant</option><option value="admission" @selected(old('role')==='admission')>Admission staff</option><option value="program_chair" @selected(old('role')==='program_chair')>Program Chair</option><option value="admin" @selected(old('role')==='admin')>Admin</option></select><p class="muted">Choose the role assigned to your account.</p></div>
<div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{old('email')}}" placeholder="Email address" required autocomplete="username"></div>
<div class="field"><label for="password">Password</label><input id="password" type="password" name="password" placeholder="Password" required autocomplete="current-password"></div>
<button class="signin" type="submit">Log in</button></form>
<div class="divider"></div><button class="create-toggle" type="button" aria-expanded="false" aria-controls="register-panel" onclick="const p=document.getElementById('register-panel');const open=p.classList.toggle('open');this.setAttribute('aria-expanded',open);if(open)p.scrollIntoView({behavior:'smooth',block:'nearest'})">Create new student account</button>
</div>
<div class="card register" id="register-panel"><h2>Create your student account</h2><p>Student accounts are for applicants. Staff accounts are managed by the university.</p><form method="post" action="{{ route('register') }}">@csrf
<div class="field"><label for="name">Full name</label><input id="name" name="name" required maxlength="150" autocomplete="name"></div>
<div class="field"><label for="new-email">Email address</label><input id="new-email" type="email" name="email" required autocomplete="email"></div>
<div class="field"><label for="new-password">Password</label><input id="new-password" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
<div class="field"><label for="password-confirmation">Confirm password</label><input id="password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
<div class="privacy"><b>Data Privacy Statement</b><p><b>Information collected:</b> The portal collects the details you provide in your account and admission application, along with documents you submit as requirements.</p><p><b>How information is used:</b> Your information supports application processing, document review, admission decisions, examination scheduling, and enrollment records.</p><p><b>Who may access it:</b> Access is limited to authorized university personnel whose work requires the information, including admission and university administration staff.</p><p><b>Document handling:</b> Uploaded files are stored in the portal for authorized review. Please submit only accurate information and documents relevant to your application.</p><p><b>Your responsibility:</b> Keep your sign-in details private and contact the university if you believe your account or information has been accessed improperly.</p><p>By checking the box below, you confirm that you have read and understood this statement and consent to the processing of your information for the purposes described above.</p><label class="muted"><input style="width:auto;height:auto" type="checkbox" name="privacy" value="1" required> I have read and accept the Data Privacy Statement.</label><button type="submit">Create student account</button></div>
</form></div>
<p class="hint">For university staff access, select your assigned account type.</p>
</section></main>
<script>
const fullName=document.getElementById('name');
fullName?.addEventListener('input',()=>{
 const start=fullName.selectionStart,end=fullName.selectionEnd;
 fullName.value=fullName.value.toLowerCase().replace(/(^|\s)(\p{L})/gu,(_,space,letter)=>space+letter.toUpperCase());
 fullName.setSelectionRange(start,end);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const refreshCsrfToken = async (form) => {
    const response = await fetch('/csrf-token', {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json' }
    });

    if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
      throw new Error('Unable to refresh the CSRF token.');
    }

    const data = await response.json();
    const tokenInput = form.querySelector('input[name="_token"]');

    if (!data.token) {
      throw new Error('Missing CSRF token in response.');
    }

    if (tokenInput) {
      tokenInput.value = data.token;
    } else {
      const hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = '_token';
      hidden.value = data.token;
      form.appendChild(hidden);
    }

    return data.token;
  };

  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      const method = (form.method || 'GET').toLowerCase();
      if (method !== 'post') return;
      if (form.dataset.csrfRefreshed === 'true') {
        delete form.dataset.csrfRefreshed;
        return;
      }

      event.preventDefault();
      form.dataset.csrfRefreshed = 'true';

      try {
        await refreshCsrfToken(form);
        form.requestSubmit();
      } catch (error) {
        form.requestSubmit();
      }
    });
  });
});
</script>
</body></html>

