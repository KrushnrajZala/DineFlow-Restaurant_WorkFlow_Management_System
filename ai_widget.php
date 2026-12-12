

<!-- ══════════ AI FOOD ASSISTANT WIDGET ══════════ -->
<button id="ai-fab" class="ai-fab" onclick="toggleAiChat()" title="AI Food Assistant">
   🤖<span class="ai-badge">AI</span>
</button>

<div id="ai-chat-window" class="ai-win">
   <div id="ai-chat-header" class="ai-head">
      <div class="ai-avatar">🍽️</div>
      <div class="ai-info">
         <h4>DineFlow AI</h4>
         <p><span class="ai-dot"></span>Food Assistant · Always Online</p>
      </div>
      <button id="ai-close-btn" class="ai-x" onclick="toggleAiChat()"><i class="fas fa-times"></i></button>
   </div>
   <div id="ai-chips" class="ai-chips">
      <span class="ai-chip" onclick="sendChip('Not spicy food')">Not Spicy</span>
      <span class="ai-chip" onclick="sendChip('Veg only')">Veg Only</span>
      <span class="ai-chip" onclick="sendChip('Non veg')">Non Veg</span>
      <span class="ai-chip" onclick="sendChip('Something sweet')">Sweet</span>
      <span class="ai-chip" onclick="sendChip('Cheap under 100 rupees')">Budget</span>
      <span class="ai-chip" onclick="sendChip('Starter suggestions')">Starters</span>
      <span class="ai-chip" onclick="sendChip('Something to drink')">Drinks</span>
   </div>
   <div id="ai-messages" class="ai-msgs">
      <div class="ai-msg bot">
         <div class="ai-bubble">
            👋 Hello! I'm your DineFlow food assistant!<br><br>
            Tell me what you're in the mood for — spicy, veg, sweet, budget-friendly — and I'll suggest the best items from our menu! 😊
         </div>
         <div class="ai-time">Just now</div>
      </div>
      <div class="ai-msg bot ai-typing" id="ai-typing">
         <div class="ai-bubble">
            <div class="ai-dots"><span></span><span></span><span></span></div>
         </div>
      </div>
   </div>
   <div id="ai-input-area" class="ai-bar">
      <input type="text" id="ai-input" placeholder="e.g. not spicy, veg, cheap..." maxlength="300"
         onkeypress="if(event.key==='Enter') sendAiMsg()">
      <button id="ai-send-btn" class="ai-send" onclick="sendAiMsg()">
         <i class="fas fa-paper-plane"></i>
      </button>
   </div>
</div>

<script>
const GROQ_KEY = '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';

const MENU_TEXT = `[Main Course]
Paneer Butter Masala (Rs.220), Dal Makhani (Rs.180), Shahi Paneer (Rs.240)

[Rice]
Veg Biryani (Rs.200), Chicken Biryani (Rs.280)

[Starter]
Chicken Tikka (Rs.280), Veg Manchurian (Rs.160), Samosa 2pcs (Rs.40), Spring Roll (Rs.80)

[Bread]
Butter Naan (Rs.40), Garlic Naan (Rs.50), Roti (Rs.20), Paratha (Rs.35)

[Drinks]
Mango Lassi (Rs.80), Masala Chai (Rs.30), Cold Coffee (Rs.90), Fresh Lime Soda (Rs.60)

[Dessert]
Gulab Jamun (Rs.60), Ice Cream 2 scoops (Rs.80), Rasmalai (Rs.70)`;

const SYSTEM_PROMPT = `You are a friendly AI food assistant for DineFlow restaurant. Help customers pick food from the menu based on their preferences.

OUR MENU:
${MENU_TEXT}

RULES:
- Only recommend items from the menu above
- Be friendly and short (max 4-5 lines)
- Not spicy: recommend Bread, Drinks, Desserts, Dal Makhani, Paneer dishes
- Spicy: recommend Chicken Tikka, Veg Manchurian, Biryani
- Veg: no chicken items
- Non veg: include Chicken Biryani, Chicken Tikka
- Sweet: Gulab Jamun, Rasmalai, Ice Cream, Mango Lassi
- Budget/cheap: items under Rs.100
- Starter: Samosa, Spring Roll, Veg Manchurian, Chicken Tikka
- Drinks: Mango Lassi, Masala Chai, Cold Coffee, Fresh Lime Soda
- Always show item name and price
- End with a friendly question like Want something else?`;

let aiOpen = false;
let aiHistory = [];
let aiTyping = false;

function toggleAiChat() {
   aiOpen = !aiOpen;
   const win = document.getElementById('ai-chat-window');
   const fab = document.getElementById('ai-fab');
   if (aiOpen) {
      win.classList.add('open');
      fab.classList.add('on');
      setTimeout(() => document.getElementById('ai-input').focus(), 300);
   } else {
      win.classList.remove('open');
      fab.classList.remove('on');
   }
}

function sendChip(text) {
   document.getElementById('ai-input').value = text;
   sendAiMsg();
}

async function sendAiMsg() {
   if (aiTyping) return;
   const input = document.getElementById('ai-input');
   const msg = input.value.trim();
   if (!msg) return;

   input.value = '';
   appendMsg('user', msg);
   aiHistory.push({ role: 'user', content: msg });
   showTyping(true);
   document.getElementById('ai-send-btn').disabled = true;

   try {
      // Build messages array — must start with user or system
      const messages = [{ role: 'system', content: SYSTEM_PROMPT }];

      // Add last 6 history messages
      const recent = aiHistory.slice(-6);
      recent.forEach(h => messages.push({ role: h.role, content: h.content }));

      const res = await fetch('https://api.groq.com/openai/v1/chat/completions', {
         method: 'POST',
         headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + GROQ_KEY
         },
         body: JSON.stringify({
            model: 'openai/gpt-oss-20b',
            max_completion_tokens: 1024,
            reasoning_effort: 'low',
            temperature: 0.7,
            messages: messages
         })
      });

      const data = await res.json();

      if (!res.ok) {
         console.error('Groq Error:', data);
         throw new Error(data?.error?.message || 'API Error ' + res.status);
      }

      const reply = data?.choices?.[0]?.message?.content?.trim() || 'Sorry, no response. Try again!';

      showTyping(false);
      document.getElementById('ai-send-btn').disabled = false;
      appendMsg('bot', reply);
      aiHistory.push({ role: 'assistant', content: reply });
      if (aiHistory.length > 12) aiHistory = aiHistory.slice(-12);

   } catch (err) {
      showTyping(false);
      document.getElementById('ai-send-btn').disabled = false;
      console.error('AI Error:', err);
      appendMsg('bot', '⚠️ Error: ' + err.message);
   }
}

function appendMsg(role, text) {
   const box = document.getElementById('ai-messages');
   const typing = document.getElementById('ai-typing');
   const now = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
   const wrap = document.createElement('div');
   wrap.className = 'ai-msg ' + role;
   wrap.innerHTML = '<div class="ai-bubble">' + escHtml(text) + '</div><div class="ai-time">' + now + '</div>';
   box.insertBefore(wrap, typing);
   box.scrollTop = box.scrollHeight;
}

function showTyping(show) {
   aiTyping = show;
   const t = document.getElementById('ai-typing');
   t.classList.toggle('show', show);
   if (show) document.getElementById('ai-messages').scrollTop = 9999;
}

function escHtml(t) {
   return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
}
</script>
<!-- ══════════ END AI WIDGET ══════════ -->
