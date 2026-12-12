
<!-- git test -->
<!-- ══════════ ADMIN AI BOT WIDGET ══════════ -->
<!-- Floating Button -->
<button id="adm-ai-fab" class="ai-fab" onclick="toggleAdmAi()" title="Admin AI Assistant">
   🧠<span class="ai-badge">ADMIN AI</span>
</button>

<!-- Chat Window -->
<div id="adm-ai-window" class="ai-win">
   <div id="adm-ai-header" class="ai-head">
      <div class="ai-avatar">📊</div>
      <div class="ai-info">
         <h4>Admin AI Assistant</h4>
         <p><span class="ai-dot"></span>Live Restaurant Data · Always Ready</p>
      </div>
      <button id="adm-close-btn" class="ai-x" onclick="toggleAdmAi()"><i class="fas fa-times"></i></button>
   </div>

   <!-- Quick Chips -->
   <div id="adm-ai-chips" class="ai-chips">
      <span class="ai-chip" onclick="admSendChip('Give me dashboard summary for today')">📊 Dashboard Summary</span>
      <span class="ai-chip" onclick="admSendChip('Show me this week sales report')">📈 Sales Report</span>
      <span class="ai-chip" onclick="admSendChip('What are the most popular items?')">🔥 Popular Items</span>
      <span class="ai-chip" onclick="admSendChip('What are the least ordered items?')">📉 Unpopular Items</span>
      <span class="ai-chip" onclick="admSendChip('What is todays total revenue?')">💰 Today Revenue</span>
      <span class="ai-chip" onclick="admSendChip('How many orders today and what is pending?')">📦 Orders Status</span>
      <span class="ai-chip" onclick="admSendChip('Give me staff status and top waiter today')">👨‍💼 Staff Status</span>
      <span class="ai-chip" onclick="admSendChip('Any suggestions to improve restaurant performance?')">💡 Suggestions</span>
   </div>

   <!-- Messages -->
   <div id="adm-ai-messages" class="ai-msgs">
      <div class="ai-msg bot">
         <div class="ai-bubble">
            👋 Hello Admin! I'm your AI Restaurant Assistant!<br><br>
            I have access to your <b>live restaurant data</b>. Ask me anything:<br>
            📊 Dashboard summary<br>
            📈 Sales reports<br>
            🔥 Popular &amp; unpopular items<br>
            💰 Revenue &amp; orders<br>
            👨‍💼 Staff performance<br><br>
            Or click any quick button above! 😊
         </div>
         <div class="ai-time">Just now</div>
      </div>
      <div class="ai-msg bot ai-typing" id="adm-typing">
         <div class="ai-bubble">
            <div class="ai-dots"><span></span><span></span><span></span></div>
         </div>
      </div>
   </div>

   <!-- Input -->
   <div id="adm-input-area" class="ai-bar">
      <input type="text" id="adm-input" placeholder="Ask anything about your restaurant..." maxlength="300"
         onkeypress="if(event.key==='Enter') admSendMsg()">
      <button id="adm-send-btn" class="ai-send" onclick="admSendMsg()">
         <i class="fas fa-paper-plane"></i>
      </button>
   </div>
</div>

<script>
const ADM_GROQ_KEY = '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';
let admOpen    = false;
let admHistory = [];
let admTyping  = false;
let admDbData  = null; // cached DB data

function toggleAdmAi() {
   admOpen = !admOpen;
   const win = document.getElementById('adm-ai-window');
   const fab = document.getElementById('adm-ai-fab');
   if (admOpen) {
      win.classList.add('open');
      fab.classList.add('on');
      setTimeout(() => document.getElementById('adm-input').focus(), 300);
      // Load DB data when first opened
      if (!admDbData) loadAdmData();
   } else {
      win.classList.remove('open');
      fab.classList.remove('on');
   }
}

// Fetch real data from PHP
async function loadAdmData() {
   try {
      const res  = await fetch('admin_ai_api.php');
      const data = await res.json();
      admDbData  = data.data || 'No data available';
   } catch(e) {
      admDbData = 'Could not load restaurant data.';
   }
}

function admSendChip(text) {
   document.getElementById('adm-input').value = text;
   admSendMsg();
}

async function admSendMsg() {
   if (admTyping) return;
   const input = document.getElementById('adm-input');
   const msg   = input.value.trim();
   if (!msg) return;

   input.value = '';
   admAppendMsg('user', msg);
   admHistory.push({ role: 'user', content: msg });
   admShowTyping(true);
   document.getElementById('adm-send-btn').disabled = true;

   // Make sure data is loaded
   if (!admDbData) await loadAdmData();

   const systemPrompt = `You are a smart AI assistant for the admin of DineFlow restaurant.
You have access to the following LIVE restaurant data:

${admDbData}

YOUR JOB:
- Answer admin questions about restaurant performance using the data above
- Be helpful, clear, and professional
- Use bullet points for lists
- Keep replies concise but informative (max 8-10 lines)
- When giving suggestions, be specific and practical
- If asked about dashboard summary: mention revenue, orders, pending items, staff status
- If asked about sales report: mention weekly data, best day, total revenue
- If asked about popular items: list top items with order counts
- If asked about unpopular items: suggest promotions or removal
- If asked for suggestions: give 2-3 practical improvement tips based on the data
- Always end with "Anything else you want to know?"
- Do not make up data — only use what is provided above`;

   try {
      const messages = [
         { role: 'system', content: systemPrompt },
         ...admHistory.slice(-8)
      ];

      const res = await fetch('https://api.groq.com/openai/v1/chat/completions', {
         method: 'POST',
         headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + ADM_GROQ_KEY
         },
         body: JSON.stringify({
            model: 'openai/gpt-oss-120b',
            max_completion_tokens: 1024,
            reasoning_effort: 'low',
            temperature: 0.5,
            messages: messages
         })
      });

      const data  = await res.json();
      if (!res.ok) throw new Error(data?.error?.message || 'API Error');
      const reply = data?.choices?.[0]?.message?.content?.trim() || 'Sorry, try again!';

      admShowTyping(false);
      document.getElementById('adm-send-btn').disabled = false;
      admAppendMsg('bot', reply);
      admHistory.push({ role: 'assistant', content: reply });
      if (admHistory.length > 12) admHistory = admHistory.slice(-12);

   } catch(err) {
      admShowTyping(false);
      document.getElementById('adm-send-btn').disabled = false;
      admAppendMsg('bot', '⚠️ Error: ' + err.message);
   }
}

function admAppendMsg(role, text) {
   const box    = document.getElementById('adm-ai-messages');
   const typing = document.getElementById('adm-typing');
   const now    = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
   const wrap   = document.createElement('div');
   wrap.className = 'ai-msg ' + role;
   wrap.innerHTML = '<div class="ai-bubble">' + admEscHtml(text) + '</div><div class="ai-time">' + now + '</div>';
   box.insertBefore(wrap, typing);
   box.scrollTop = box.scrollHeight;
}

function admShowTyping(show) {
   admTyping = show;
   const t = document.getElementById('adm-typing');
   t.classList.toggle('show', show);
   if (show) document.getElementById('adm-ai-messages').scrollTop = 9999;
}

function admEscHtml(t) {
   return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
}
</script>
<!-- ══════════ END ADMIN AI WIDGET ══════════ -->
