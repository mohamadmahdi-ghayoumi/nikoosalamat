import React, { lazy, Suspense, useEffect, useState } from 'react'
import ArticleSEOChecklist from '../../../components/ui/ArticleSEOChecklist.jsx'
import ContentBody from '../../../components/ui/ContentBody.jsx'
import { magazineCategories } from '../../articles/data/magazineCategories.js'

const RichArticleEditor = lazy(() => import('../../../components/ui/RichArticleEditor.jsx'))

export default function ArticleForm({
  busy,
  editingArticle,
  onCancel,
  saveArticle,
  token,
}) {
  const [uploading, setUploading] = useState(false)
  const [preview, setPreview] = useState(false)
  const [published, setPublished] = useState(editingArticle?.published ?? true)
  const [title, setTitle] = useState(editingArticle?.title || '')
  const [excerpt, setExcerpt] = useState(editingArticle?.excerpt || '')
  const [body, setBody] = useState(editingArticle?.body || '')
  useEffect(() => {
    setTitle(editingArticle?.title || '')
    setExcerpt(editingArticle?.excerpt || '')
    setBody(editingArticle?.body || '')
  }, [editingArticle])
  return (
    <form
      className="admin-product-form admin-editor-form"
      onSubmit={(event) => {
        if (uploading) event.preventDefault()
        else saveArticle(event)
      }}
      onReset={() => {
        setTitle('')
        setExcerpt('')
        setBody('')
      }}
      key={editingArticle?.id || 'new'}
    >
      <div className="form-heading">
        <span>{editingArticle ? 'ویرایش مقاله' : 'مقاله تازه'}</span>
        <h2>{editingArticle ? editingArticle.title : 'افزودن مقاله'}</h2>
      </div>
      <label>
        عنوان مقاله (عنوان اصلی صفحه / H1)
        <input
          name="title"
          defaultValue={editingArticle?.title || ''}
          onChange={(event) => setTitle(event.target.value)}
          maxLength={180}
          required
        />
      </label>
      <label>
        شناسه انگلیسی
        <input
          name="slug"
          dir="ltr"
          pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
          placeholder="hoof-care-guide"
          defaultValue={editingArticle?.slug || ''}
          required
        />
      </label>
      <label>
        خلاصه مقاله (توضیح صفحه برای موتورهای جست‌وجو)
        <textarea
          name="excerpt"
          rows="3"
          defaultValue={editingArticle?.excerpt || ''}
          onChange={(event) => setExcerpt(event.target.value)}
          maxLength={500}
          required
        />
      </label>
      <label>
        دسته‌بندی مجله
        <select name="category" defaultValue={editingArticle?.category || 'general'} required>
          <option value="general">عمومی / بدون دسته‌بندی</option>
          {magazineCategories
            .filter((item) => item.slug !== 'latest')
            .map((item) => (
              <option value={item.slug} key={item.slug}>
                {item.label}
              </option>
            ))}
        </select>
        <small>مقاله در «جدیدترین‌ها» و دسته‌بندی انتخاب‌شده نمایش داده می‌شود.</small>
      </label>
      <Suspense fallback={<p>در حال آماده‌سازی ویرایشگر متن…</p>}>
        <RichArticleEditor
          key={editingArticle?.id || 'new'}
          initialValue={editingArticle?.body || ''}
          disabled={busy}
          token={token}
          onPending={setUploading}
          onContentChange={setBody}
        />
      </Suspense>
      <label className="admin-file">
        تصویر شاخص <small>JPG، PNG یا WebP تا ۳ مگابایت</small>
        <input name="image" type="file" accept="image/jpeg,image/png,image/webp" />
      </label>
      <div className="admin-options">
        <label className="admin-check">
          <input
            name="published"
            type="checkbox"
            checked={published}
            onChange={(event) => setPublished(event.target.checked)}
          />{' '}
          نمایش در سایت
        </label>
        {editingArticle?.image_url && (
          <label className="admin-check danger">
            <input name="remove_image" type="checkbox" /> حذف تصویر فعلی
          </label>
        )}
      </div>
      <div className="admin-form-actions">
        <button className="button primary" type="submit" disabled={busy || uploading}>
          {editingArticle ? 'ذخیره مقاله' : published ? 'انتشار مقاله' : 'ذخیره پیش‌نویس'}
        </button>
          <button className="button outline" type="button" disabled={busy || uploading} onClick={() => setPreview(!preview)} aria-expanded={preview}>
            {preview ? 'بستن پیش‌نمایش' : 'پیش‌نمایش'}
          </button>
          <button className="button outline" type="button" disabled={busy || uploading} onClick={onCancel}>
            انصراف
          </button>
      </div>
      {preview && <section className="admin-surface admin-overview" aria-label="پیش‌نمایش مقاله">
        <h2>{title || 'عنوان مقاله'}</h2><p>{excerpt}</p><ContentBody text={body} />
      </section>}
      <ArticleSEOChecklist title={title} excerpt={excerpt} body={body} />
    </form>
  )
}
