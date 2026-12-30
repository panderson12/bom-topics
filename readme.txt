=== Topic Browser ===
Version: 0.2.2

A Topics page for the blog, built on its categories. Six top categories
(Doctrine, Attributes of Christ, Personal worship, Church organization,
Family and relationships, Practical living) hold groups and topic headings.
Each heading shows how many posts it holds; opening it lists its posts by
category, newest first, with each post's one-sentence summary where there is
one. In Attributes of Christ, opposites such as Pride sit apart under
"Opposites". A "Find a topic" box finds any top category, group or heading by
name, or by a category inside it (Pride leads to Humility), and opens it.

== Install ==
Use one route only, so there is only one copy of the plugin:
- GitHub Deployments: repository panderson12/bom-topics, branch main,
  destination /wp-content/plugins/bom-topics. Then make sure Topic Browser is
  active under Plugins.
- Or zip the files and use Plugins > Add New > Upload Plugin.

== Use ==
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
