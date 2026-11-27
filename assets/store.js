(() => {
  const dock = document.getElementById('cartDock');
  if (!dock) return;
  const modal = document.getElementById('cartModal');
  const cartItems = document.getElementById('cartItems');
  const cartCount = document.getElementById('cartCount');
  const cartTotal = document.getElementById('cartTotal');
  const payload = document.getElementById('cartPayload');
  const cart = new Map();
  const products = [...document.querySelectorAll('.add-cart')].map(button => {
    const card = button.closest('.product-card');
    const title = card.querySelector('h3').textContent.trim();
    const price = Number(card.querySelector('.product-title-row strong').textContent.replace('€','').replace(/\./g,'').replace(',','.').trim());
    return {id:button.dataset.id,title,price};
  });
  const catalog = new Map(products.map(p => [p.id,p]));
  const euro = value => new Intl.NumberFormat('nl-NL',{style:'currency',currency:'EUR'}).format(value);
  function render() {
    const count = [...cart.values()].reduce((sum,item) => sum + item.qty,0);
    const total = [...cart.values()].reduce((sum,item) => sum + item.price * item.qty,0);
    dock.hidden = count === 0;
    cartCount.textContent = count;
    cartTotal.textContent = euro(total);
    payload.value = JSON.stringify([...cart.values()].map(({id,qty}) => ({id,qty})));
    cartItems.innerHTML = '';
    for (const item of cart.values()) {
      const row = document.createElement('div');
      row.className = 'cart-row';
      const name = document.createElement('strong'); name.textContent = item.title;
      const price = document.createElement('span'); price.textContent = euro(item.price * item.qty);
      const controls = document.createElement('div'); controls.className = 'qty-controls';
      const minus = document.createElement('button'); minus.type='button'; minus.textContent='−'; minus.setAttribute('aria-label','Aantal verminderen');
      const qty = document.createElement('span'); qty.textContent=item.qty;
      const plus = document.createElement('button'); plus.type='button'; plus.textContent='+';
      const remove = (delta) => { item.qty += delta; if(item.qty < 1) cart.delete(item.id); if(item.qty > 5) item.qty=5; render(); };
      minus.addEventListener('click',()=>remove(-1)); plus.addEventListener('click',()=>remove(1));
      controls.append(minus,qty,plus);
      row.append(name,price,controls); cartItems.append(row);
    }
  }
  document.querySelectorAll('.add-cart').forEach(button => button.addEventListener('click',() => {
    const p = catalog.get(button.dataset.id); if(!p) return;
    const existing = cart.get(p.id);
    if(existing) existing.qty = Math.min(5,existing.qty+1);
    else cart.set(p.id,{...p,qty:1});
    render();
    button.textContent='Toegevoegd ✓';
    setTimeout(()=>button.innerHTML='Toevoegen aan bestelling <span>＋</span>',1000);
  }));
  document.getElementById('openCart').addEventListener('click',()=>{modal.hidden=false;document.body.classList.add('modal-open');});
  const close = () => {modal.hidden=true;document.body.classList.remove('modal-open');};
  document.getElementById('closeCart').addEventListener('click',close);
  modal.addEventListener('click',event=>{if(event.target===modal)close();});
  document.addEventListener('keydown',event=>{if(event.key==='Escape')close();});
  document.getElementById('checkoutForm').addEventListener('submit',event=>{
    if(cart.size===0){event.preventDefault();alert('Je winkelwagen is leeg.');}
    payload.value=JSON.stringify([...cart.values()].map(({id,qty})=>({id,qty})));
  });
  render();
})();