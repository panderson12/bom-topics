=== Topic Browser ===
Version: 0.3.4

A Topics page for the blog, built on its categories, in three views:
- The Topics page: six boxes, one for each top category (Doctrine, Attributes
  of Christ, Personal worship, Church organization, Family and relationships,
  Practical living), each listing its groups or topics with their counts.
  Each top category has a color of its own, carried to its pages.
- A category, at its own address such as /topics/doctrine/: its groups as
  boxes in columns, each holding a box for each topic with its post count.
  Categories without groups show their topics as boxes, with the categories
  inside each and, in Attributes of Christ, its Opposites in small type.
- A topic, at its own address such as /topics/doctrine/faith/: only that
  topic, with its posts by category in columns, newest first, each with its
  one-sentence summary where there is one; Opposites set apart. Topics over
  100 posts show the newest 30 of each long list, with "Show all".
A "Find a topic" box on every view finds a top category, group or topic by
name, or by a category inside it (Pride leads to Humility), and goes there.

Every view is a real page: it works without scripts, has its own title and
canonical address, and is listed in the sitemap (Jetpack's sitemap on
WordPress.com, or WordPress's own wp-sitemap.xml). With scripts on, moving
between views happens without reloading the page.

== Install ==
Use one route only, so there is only one copy of the plugin:
- GitHub Deployments: repository panderson12/bom-topics, branch main,
  destination /wp-content/plugins/bom-topics. Then make sure Topic Browser is
  active under Plugins.
- Or zip the files and use Plugins > Add New > Upload Plugin.

== Use ==
- [topic_list] shows only the top categories as rows (color, name, post
  count), each linking to its page; it is for the home page or a sidebar.
  Don't put [topic_browser] on the home page: the Topics page is the one page
  that holds [topic_browser], and the front page is never used for it.
- The page that already has [topic_browser] shows the new browser; nothing to
  change there. Optional: title="..." puts a heading over it.
- Tools > Topic browser: edit the outline. It is plain text; the notes at its
  top explain each kind of line. You can add a short description under any top
  category, group, heading or subtopic with a line starting with "=".
  Headings can hold subtopics (a line starting with ">", then post IDs or web
  addresses), which can include posts from other categories.
- The same screen lists category names it can't find, categories left out of
  the outline, headings with more than 100 posts, and what is left over from
  version 0.1.0.
- Counts come from your categories and update when you publish or
  recategorize a post.
- Addresses come from the names in the outline, so reordering the outline
  doesn't change them; renaming a category or topic does. They sit under
  whichever published page holds [topic_browser]. If that page is renamed or
  moved, the addresses follow it, and the old ones lead to the new ones.
- Tools > Topic browser shows the addresses and warns if a page under the
  Topics page has the same slug as a category (the category takes it). If a
  category or topic address ever shows "Page not found", go to Settings >
  Permalinks and click Save Changes once.
