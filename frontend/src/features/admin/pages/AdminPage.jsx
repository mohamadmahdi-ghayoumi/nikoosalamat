import React, { useEffect, useRef, useState } from 'react'
import useAdminController from '../hooks/useAdminController.js'
import AdminLogin from '../components/AdminLogin.jsx'
import AdminHeader from '../components/AdminHeader.jsx'
import AdminTabs, { adminSections } from '../components/AdminTabs.jsx'
import AdminDashboard, { siteShortcuts } from '../components/AdminDashboard.jsx'
import ProductsManager from '../components/ProductsManager.jsx'
import PagesManager from '../components/PagesManager.jsx'
import ArticlesManager from '../components/ArticlesManager.jsx'
import SupportInbox from '../../support/SupportInbox.jsx'
import FaqManager from '../components/FaqManager.jsx'

const SiteCustomizer = React.lazy(() => import('../../site/SiteCustomizer.jsx'))
const siteEditors = { site: 'pages', about: 'content', contact: 'content', menus: 'menus', media: 'media', settings: 'theme' }

export default function AdminPage({ showNotice }) {
  const manager = useAdminController(showNotice)
  const { activeTab } = manager
  const [dirty, setDirty] = useState(false)
  const [menuOpen, setMenuOpen] = useState(false)
  const [options, setOptions] = useState({})
  const [draftsOnly, setDraftsOnly] = useState(false)
  const workspace = useRef(null)
  const title = [...adminSections, ...siteShortcuts].find(([id]) => id === activeTab)?.[1]

  useEffect(() => {
    if (!dirty) return
    const warn = (event) => { event.preventDefault(); event.returnValue = true }
    window.addEventListener('beforeunload', warn)
    return () => window.removeEventListener('beforeunload', warn)
  }, [dirty])

  useEffect(() => {
    if (!options.newArticle || activeTab !== 'articles') return
    workspace.current?.querySelector('input[name="title"]')?.focus()
  }, [activeTab, options.newArticle])

  const canLeave = () => !dirty || window.confirm('تغییرات ذخیره نشده‌اند. از این بخش خارج می‌شوید؟')
  const open = (tab, nextOptions = {}) => {
    if (tab === activeTab) {
      setMenuOpen(false)
      return
    }
    if (manager.busy || !canLeave()) return
    setDirty(false)
    setMenuOpen(false)
    setOptions(nextOptions)
    setDraftsOnly(Boolean(nextOptions.drafts))
    manager.setEditingProduct(null)
    if (nextOptions.newArticle) manager.setEditingArticle(null)
    manager.setActiveTab(tab)
    window.scrollTo(0, 0)
  }

  if (manager.checking) return <main className="admin-loading">در حال بررسی دسترسی…</main>
  if (!manager.admin) return <AdminLogin busy={manager.busy} login={manager.login} />
  const showHeading = !['dashboard', 'products'].includes(activeTab)

  return (
    <div className="admin-workspace" dir="rtl" onKeyDown={(event) => {
      if (event.key === 'Escape' && menuOpen) {
        setMenuOpen(false)
        workspace.current?.querySelector('.admin-menu-toggle')?.focus()
      }
    }}>
      {menuOpen && <button className="admin-menu-backdrop" aria-label="بستن منوی مدیریت" onClick={() => setMenuOpen(false)} />}
      <aside className={`admin-sidebar${menuOpen ? ' is-open' : ''}`} id="admin-sidebar">
        <a className="admin-brand" href="/" target="_blank" rel="noopener">
          <img src="/images/hns-logo.png" alt="" /><span>حال نیکو سلامت</span>
        </a>
        <AdminTabs activeTab={activeTab} setActiveTab={open} />
        <button className="admin-signout" disabled={manager.busy} onClick={() => {
          if (!canLeave()) return
          setDirty(false)
          setMenuOpen(false)
          setOptions({})
          manager.logout()
        }}>خروج از حساب</button>
      </aside>
      <div className="admin-workspace-body" ref={workspace}>
        <AdminHeader admin={manager.admin} title={title} menuOpen={menuOpen} toggleMenu={() => setMenuOpen(!menuOpen)} />
        <main className="admin-workspace-main">
          {showHeading && <div className="admin-title-row">
            <h1>{title}</h1>
            {['pages', 'articles'].includes(activeTab) && <label className="admin-draft-filter">
              <input type="checkbox" checked={draftsOnly} onChange={(event) => setDraftsOnly(event.target.checked)} /> فقط پیش‌نویس‌ها
            </label>}
          </div>}
          {activeTab === 'dashboard' && <AdminDashboard token={manager.token} articles={manager.articles} pages={manager.pages}
            open={open} addProduct={() => open('products', { createProduct: true })}
            draftSection={(tab) => open(tab, { drafts: true })} />}
          {activeTab === 'products' && <ProductsManager manager={manager} startCreating={options.createProduct} dirty={dirty} setDirty={setDirty} />}
          {Object.hasOwn(siteEditors, activeTab) && (
            <>
              {activeTab === 'site' && <nav className="admin-site-shortcuts" aria-label="ویرایش صفحات">
                {siteShortcuts.map(([id, label]) => id === 'home'
                  ? <a className="button outline" key={id} href="/">{label}</a>
                  : <button className="button outline" key={id} onClick={() => open(id)}>{label}</button>)}
              </nav>}
              <React.Suspense fallback={<p role="status">دریافت مدیریت سایت…</p>}>
                <SiteCustomizer key={activeTab} initialTab={siteEditors[activeTab]}
                  pageScope={['about', 'contact'].includes(activeTab) ? activeTab : undefined}
                  token={manager.token} showNotice={showNotice} onDirtyChange={setDirty} />
              </React.Suspense>
            </>
          )}
          {activeTab === 'support' && <SupportInbox token={manager.token} initialConversation={options.conversation} />}
          {activeTab === 'faqs' && <FaqManager token={manager.token} />}
          {activeTab === 'pages' && (
            <PagesManager pages={draftsOnly ? manager.pages.filter((item) => !item.published) : manager.pages}
              busy={manager.busy} savePage={manager.savePage} token={manager.token} editFooter={() => open('menus')} />
          )}
          {activeTab === 'articles' && (
            <ArticlesManager token={manager.token} busy={manager.busy} startCreating={options.newArticle}
              onDirty={setDirty} canLeave={canLeave}
              articles={draftsOnly ? manager.articles.filter((item) => !item.published) : manager.articles}
              editingArticle={manager.editingArticle} setEditingArticle={manager.setEditingArticle}
              saveArticle={manager.saveArticle} removeArticle={manager.removeArticle} />
          )}
        </main>
      </div>
    </div>
  )
}
