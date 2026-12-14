=== Topic Browser ===
Version: 0.1.0

A Topics page for the blog. Doctrine groups follow the 28 lessons of the
Religion 275 course (Teachings and Doctrine of the Book of Mormon, 2021
manual), in unit order; practical groups sit below a line. Each group opens
with its main insights (one-sentence summaries of chosen posts), each with
the posts behind it in scripture order. Tap a post to see its summary and
a link to it.

== Install ==
Use one route only, so there is only one copy of the plugin:
- Zip: Plugins > Add New > Upload Plugin; choose bom-topics.zip; Activate.
- GitHub Deployments: repository panderson12/bom-topics, branch main,
  destination /wp-content/plugins/bom-topics (the files are at the top of
  the repository). Then activate Topic Browser under Plugins.
If Plugins ever lists Topic Browser twice, deactivate and delete one.

== Setup ==
1. Tools > Topic groups setup: click "Set up topic groups". It makes the
   groups and puts each post in its groups. It is safe to run again: it adds
   what is missing and keeps your changes. Tick "Replace" only to reset
   lesson numbers, units, order and main insights from the plugin's file.
2. Make a page (for example "Topics") and add a Shortcode block:
     [topic_browser]
   Optional: title="..." changes the heading over the lessons;
   per_card="6" sets how many posts each card shows before "Show more".
   Leave the page out of the menu until it is ready.

== Day to day ==
- Post editor: the "Topic groups" box lets you put a post in one or more
  groups. A new post shows under "More posts" in its group until you add it
  under an insight.
- Posts > Topic groups: edit a group's name, lesson number, unit, order and
  main insights (one post per line, by ID or web address; the post's
  one-sentence summary is the insight).
- Summaries and scripture references come from the Passage viewer fields on
  each post (One-sentence summary, Main passages, Scripture references).
