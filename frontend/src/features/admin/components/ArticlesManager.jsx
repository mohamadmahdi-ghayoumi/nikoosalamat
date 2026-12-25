import React, { useState } from 'react'
import Icon from '../../../components/ui/Icon.jsx'
import ArticleForm from './ArticleForm.jsx'
import ArticleList from './ArticleList.jsx'

export default function ArticlesManager({
  busy, articles, editingArticle, setEditingArticle, saveArticle, removeArticle, token,
  startCreating, onDirty, canLeave,
}) {
  const [creating, setCreating] = useState(Boolean(startCreating))
  const close = () => {
    onDirty(false)
    setEditingArticle(null)
    setCreating(false)
  }
  if (creating || editingArticle) return (
    <div onChange={() => onDirty(true)} onInput={() => onDirty(true)}>
      <ArticleForm key={editingArticle?.id || 'new'} busy={busy} editingArticle={editingArticle}
        onCancel={() => canLeave() && close()}
        saveArticle={async (event) => { if (await saveArticle(event)) close() }} token={token} />
    </div>
  )
  return (
    <>
      <div className="admin-article-actions">
        <button className="button primary" disabled={busy} onClick={() => setCreating(true)}><Icon name="plus" size={18} /> افزودن مقاله</button>
      </div>
      <ArticleList articles={articles} setEditingArticle={setEditingArticle} removeArticle={removeArticle} />
    </>
  )
}
