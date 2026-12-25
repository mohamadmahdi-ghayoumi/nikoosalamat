import React, { useEffect, useState } from 'react'
import Icon from '../../../components/ui/Icon.jsx'
import { supportRequest } from '../../support/supportApi.jsx'

const count = new Intl.NumberFormat('fa-IR')

export const siteShortcuts = [
  ['home', 'صفحه اصلی'],
  ['about', 'درباره ما'],
  ['contact', 'ارتباط با ما'],
  ['menus', 'منوها و فوتر'],
]

export default function AdminDashboard({ token, articles, pages, open, addProduct, draftSection }) {
  const [unanswered, setUnanswered] = useState(null)
  const [error, setError] = useState(false)
  useEffect(() => {
    let active = true
    let timer
    async function refresh() {
      try {
        const rows = await supportRequest('/conversations', {}, null, token)
        if (active) {
          setUnanswered(rows.filter((item) => !item.closed && item.last_role === 'visitor'))
          setError(false)
        }
      } catch {
        if (active) setError(true)
      } finally {
        if (active) timer = window.setTimeout(refresh, 15000)
      }
    }
    refresh()
    return () => { active = false; window.clearTimeout(timer) }
  }, [token])
  const stats = [
    ['پیام بی‌پاسخ', error ? null : unanswered?.length, 'mail', () => open('support')],
    ['مقاله پیش‌نویس', articles.filter((item) => !item.published).length, 'document', () => draftSection('articles')],
    ['راهکار پیش‌نویس', pages.filter((item) => !item.published).length, 'shield', () => draftSection('pages')],
  ]
  return (
    <>
      <div className="admin-title-row"><h1>پیشخوان</h1><button className="button primary" onClick={addProduct}><Icon name="plus" size={19} /> افزودن محصول</button></div>
      <div className="admin-stats">
        {stats.map(([label, total, icon, action]) => (
          <button type="button" className="admin-surface admin-stat" key={label} onClick={action}>
            <span className="admin-tile-icon"><Icon name={icon} size={28} /></span>
            <span><strong>{total == null ? '—' : count.format(total)}</strong>{label}</span>
          </button>
        ))}
      </div>
      <section className="admin-quick">
        <h2>دسترسی سریع</h2>
        <div>
          <button onClick={addProduct}><Icon name="bag" /> افزودن محصول</button>
          <button onClick={() => open('articles', { newArticle: true })}><Icon name="document" /> نوشتن مقاله</button>
          <button onClick={() => open('pages')}><Icon name="shield" /> ویرایش راهکار</button>
          <a href="/"><Icon name="home" /> ویرایش صفحه اصلی</a>
        </div>
      </section>
      <div className="admin-dashboard-grid">
        <section className="admin-surface admin-overview">
          <h2>پیام‌های بی‌پاسخ</h2>
          {error && <p>دریافت پیام‌ها انجام نشد.</p>}
          {!error && unanswered === null && <p role="status">در حال دریافت پیام‌ها…</p>}
          {!error && unanswered?.length === 0 && <p>پیام بی‌پاسخی وجود ندارد.</p>}
          {unanswered?.slice(0, 5).map((item) => (
            <div className="admin-overview-row" key={item.id}>
              <strong>مهمان <bdi>{item.id.slice(0, 8)}</bdi></strong>
              <span className="admin-message-preview" dir="auto">{item.preview || 'گفت‌وگو'}</span>
              <time>{new Date(item.updated_at * 1000).toLocaleString('fa-IR')}</time>
              <button onClick={() => open('support', { conversation: item.id })}>پاسخ <Icon name="arrow" size={16} /></button>
            </div>
          ))}
        </section>
        <section className="admin-surface admin-overview">
          <h2>صفحات سایت</h2>
          {siteShortcuts.map(([id, label]) => (
            <div className="admin-overview-row" key={id}><span>{label}</span>
              {id === 'home' ? <a href="/" aria-label={`ویرایش ${label}`}><Icon name="edit" size={19} /></a>
                : <button aria-label={`ویرایش ${label}`} onClick={() => open(id)}><Icon name="edit" size={19} /></button>}
            </div>
          ))}
        </section>
      </div>
    </>
  )
}
