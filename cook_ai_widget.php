

<!-- ══════════ COOK AI WIDGET ══════════ -->
<button id="cook-ai-fab" class="ai-fab" onclick="toggleCookAi()" title="Kitchen AI Assistant">
   👨‍🍳<span class="ai-badge">AI</span>
</button>

<div id="cook-ai-window" class="ai-win">
   <div id="cook-ai-header" class="ai-head">
      <div class="ai-avatar">🍳</div>
      <div class="ai-info">
         <h4>Kitchen AI Assistant</h4>
         <p><span class="ai-dot"></span>Live Kitchen Data · Always Ready</p>
      </div>
      <button id="cook-close-btn" class="ai-x" onclick="toggleCookAi()"><i class="fas fa-times"></i></button>
   </div>
   <div id="cook-ai-chips" class="ai-chips">
      <span class="ai-chip" onclick="cookSendChip('What orders are waiting right now?')">⏳ Waiting Orders</span>
      <span class="ai-chip" onclick="cookSendChip('What is currently cooking?')">🔥 Cooking Now</span>
      <span class="ai-chip" onclick="cookSendChip('Which order is waiting longest?')">⚠️ Oldest Order</span>
      <span class="ai-chip" onclick="cookSendChip('How many orders completed today?')">✅ Completed Today</span>
      <span class="ai-chip" onclick="cookSendChip('What are top ordered items today?')">📊 Top Items</span>
      <span class="ai-chip" onclick="cookSendChip('Give me full kitchen summary right now')">📋 Kitchen Summary</span>
      <span class="ai-chip" onclick="cookSendChip('Which order should I prioritize first?')">💡 What To Cook First</span>
   </div>
   <div id="cook-ai-messages" class="ai-msgs">
      <div class="ai-msg bot">
         <div class="ai-bubble">
            👨‍🍳 Hello Chef! I'm your Kitchen AI Assistant!<br><br>
            I have access to your <b>live kitchen orders</b>. Ask me:<br>
            ⏳ Waiting &amp; cooking orders<br>
            ⚠️ Oldest pending order<br>
            ✅ Completed today<br>
            💡 What to cook first<br><br>
            Click a quick button or type anything! 🍳
         </div>
         <div class="ai-time">Just now</div>
      </div>
      <div class="ai-msg bot ai-typing" id="cook-typing">
         <div class="ai-bubble">
            <div class="ai-dots"><span></span><span></span><span></span></div>
         </div>
      </div>
   </div>
   <div id="cook-input-area" class="ai-bar">
      <input type="text" id="cook-input" placeholder="Ask about kitchen orders..." maxlength="300"
         onkeypress="if(event.key==='Enter') cookSendMsg()">
      <button id="cook-send-btn" class="ai-send" onclick="cookSendMsg()">
         <i class="fas fa-paper-plane"></i>
      </button>
   </div>
</div>

<script>
const COOK_GROQ_KEY = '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';
let cookOpen    = false;
let cookHistory = [];
let cookTyping  = false;
let cookDbData  = null;

function toggleCookAi() {
   cookOpen = !cookOpen;
   const win = document.getElementById('cook-ai-window');
   const fab = document.getElementById('cook-ai-fab');
   if (cookOpen) {
      win.classList.add('open');
      fab.classList.add('on');
      setTimeout(() => document.getElementById('cook-input').focus(), 300);
      if (!cookDbData) loadCookData();
   } else {
      win.classList.remove('open');
      fab.classList.remove('on');
   }
}

async function loadCookData() {
   try {
      const res  = await fetch('cook_ai_api.php');
      const data = await res.json();
      cookDbData = data.data || 'No data available';
   } catch(e) {
      cookDbData = 'Could not load kitchen data.';
   }
}

function cookSendChip(text) {
   document.getElementById('cook-input').value = text;
   cookSendMsg();
}

async function cookSendMsg() {
   if (cookTyping) return;
   const input = document.getElementById('cook-input');
   const msg   = input.value.trim();
   if (!msg) return;

   input.value = '';
   cookAppendMsg('user', msg);
   cookHistory.push({ role: 'user', content: msg });
   cookShowTyping(true);
   document.getElementById('cook-send-btn').disabled = true;

   if (!cookDbData) await loadCookData();

   const systemPrompt = `You are a smart Kitchen AI assistant for DineFlow restaurant cook.
You have access to LIVE kitchen order data:

${cookDbData}

YOUR JOB:
- Help cook manage kitchen orders efficiently
- Be clear, direct and quick (cook is busy!)
- Keep replies short (max 6 lines)
- When asked about waiting orders: list them with wait time, oldest first
- When asked what to cook first: suggest based on longest wait time and cooking time
- When asked about cooking now: list items currently cooking
- When asked for summary: give quick overview of all pending + cooking + completed
- Use emojis to make it easy to scan quickly
- Always end with a quick tip if relevant
- Do not make up data — only use what is provided above`;

   try {
      const messages = [
         { role: 'system', content: systemPrompt },
         ...cookHistory.slice(-8)
      ];

      const res = await fetch('https://api.groq.com/openai/v1/chat/completions', {
         method: 'POST',
         headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + COOK_GROQ_KEY
         },
         body: JSON.stringify({
            model: 'openai/gpt-oss-120b',
            max_completion_tokens: 1024,
            reasoning_effort: 'low',
            temperature: 0.4,
            messages: messages
         })
      });

      const data  = await res.json();
      if (!res.ok) throw new Error(data?.error?.message || 'API Error');
      const reply = data?.choices?.[0]?.message?.content?.trim() || 'Sorry, try again!';

      cookShowTyping(false);
      document.getElementById('cook-send-btn').disabled = false;
      cookAppendMsg('bot', reply);
      cookHistory.push({ role: 'assistant', content: reply });
      if (cookHistory.length > 12) cookHistory = cookHistory.slice(-12);

   } catch(err) {
      cookShowTyping(false);
      document.getElementById('cook-send-btn').disabled = false;
      cookAppendMsg('bot', '⚠️ Error: ' + err.message);
   }
}

function cookAppendMsg(role, text) {
   const box    = document.getElementById('cook-ai-messages');
   const typing = document.getElementById('cook-typing');
   const now    = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
   const wrap   = document.createElement('div');
   wrap.className = 'ai-msg ' + role;
   wrap.innerHTML = '<div class="ai-bubble">' + cookEscHtml(text) + '</div><div class="ai-time">' + now + '</div>';
   box.insertBefore(wrap, typing);
   box.scrollTop = box.scrollHeight;
}

function cookShowTyping(show) {
   cookTyping = show;
   const t = document.getElementById('cook-typing');
   t.classList.toggle('show', show);
   if (show) document.getElementById('cook-ai-messages').scrollTop = 9999;
}

function cookEscHtml(t) {
   return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
}
</script>
<!-- ══════════ END COOK AI WIDGET ══════════ -->
