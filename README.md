# Notfellchen Plugin

This plugin allows you to embed animal adoption notices from notfellchen.org on your Website via shortcode. You only
need to specify the rescue organization and you api token. Both can be obtained
from [notfellchen.org](https://notfellchen.org).

**Organization ID**

Get the organization ID by searching for the rescue organization
on [this site](https://notfellchen.org/tierschutzorganisationen/)
and opening the one that you are interested in and copying the ID from the URL (the number).

**API Token**

Got to [your profile](https://notfellchen.org/user/me/) and select "Advanced Settings". Create and copy the API token.

## Development

Use the following command to pack the plugin

```zsh
zip --recurse-paths notfellchen.zip  ./ --exclude notfellchen.zip --exclude .idea/\* --exclude .git/\* --exclude \*.gitignore
```

# Licenses

This plugin itself is licensed under [AGPLv3](LICENSE). However, it includes the following libraries under different
licenses:

| Library    | License                 |
|------------|-------------------------|
| Photoswipe | [MIT](licenses/MIT.txt) |
| Bulma      | [MIT](licenses/MIT.txt) |
| Parsedown  | [MIT](licenses/MIT.txt) |