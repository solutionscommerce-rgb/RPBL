import { defineType, defineField } from 'sanity'
import { PlayIcon } from '@sanity/icons/Play'

export const learningLesson = defineType({
  name: 'learningLesson',
  title: 'Learning Centre Lesson',
  type: 'document',
  icon: PlayIcon,
  fields: [
    defineField({ name: 'title', title: 'Lesson Title', type: 'string', validation: (r) => r.required() }),
    defineField({
      name: 'track',
      title: 'Learning Category',
      type: 'string',
      options: {
        list: [
          { title: 'Daily Life with RP', value: 'daily-life' },
          { title: 'Accessibility', value: 'accessibility' },
          { title: 'Using AI with RP', value: 'using-ai' },
          { title: 'Diagnosis and Finding Treatments', value: 'diagnosis-treatments' },
        ],
      },
      validation: (r) => r.required(),
    }),
    defineField({ name: 'status', title: 'Status', type: 'string', options: { list: ['planned', 'published'] }, initialValue: 'planned' }),
    defineField({ name: 'osDeviceVersion', title: 'OS / Device Version', type: 'string' }),
    defineField({ name: 'summary', title: 'Plain-Language Summary', type: 'text', rows: 3 }),
    defineField({ name: 'videoUrl', title: 'In-App Video Stream / URL', type: 'url' }),
    defineField({ name: 'captionsVttUrl', title: 'Captions (.vtt) URL', type: 'url' }),
    defineField({ name: 'transcript', title: 'Full Transcript', type: 'text', rows: 6 }),
  ],
})
